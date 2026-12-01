<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VerificationChallenge;
use App\Notifications\AccountPasswordReset;
use App\Services\VerificationCodeDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('services.verification_code_driver', 'resend');
        config()->set('services.resend.key', 'test-resend-key');
        config()->set('services.resend.from', 'AlToque <login@example.com>');
        Http::fake(['https://api.resend.com/emails' => Http::response(['id' => 'email-test'], 200)]);
    }

    private function sentCode(): string
    {
        $code = null;
        Http::assertSent(function (ClientRequest $request) use (&$code): bool {
            preg_match('/\b(\d{6})\b/', (string) ($request->data()['text'] ?? ''), $matches);
            $code = $matches[1] ?? null;
            return $code !== null;
        });
        $this->assertNotNull($code);
        return $code;
    }

    public function test_registration_requires_password_and_email_code_before_login(): void
    {
        $this->post('/register', [
            'name' => 'Test Passenger',
            'email' => 'passenger@example.com',
            'password' => 'SafePassword123',
            'password_confirmation' => 'SafePassword123',
        ])->assertRedirect(route('auth.challenge'));

        $user = User::where('email', 'passenger@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('SafePassword123', $user->password));
        $this->assertNull($user->email_verified_at);
        $this->assertGuest();

        $this->post('/auth/code', ['code' => $this->sentCode()])->assertRedirect(route('altoque'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_password_login_requires_valid_session_bound_code(): void
    {
        $user = User::factory()->create(['password' => 'SafePassword123']);
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        Http::assertNothingSent();
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'SafePassword123'])
            ->assertRedirect(route('auth.challenge'));
        $code = $this->sentCode();
        $this->assertGuest();
        $this->post('/auth/code', ['code' => 'wrong'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post('/auth/code', ['code' => $code])->assertRedirect(route('altoque'));
        $this->assertAuthenticatedAs($user);
        $this->post('/auth/logout')->assertOk();
        $this->post('/auth/code', ['code' => $code])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_driver_registration_verifies_before_signing_in(): void
    {
        config()->set('altoque_driver.domain', 'driver.altoquetaxi.test');
        $this->post('http://driver.altoquetaxi.test/register', $this->vehicleData() + [
            'name' => 'Test Driver',
            'email' => 'driver@example.com',
            'password' => 'SafePassword123',
            'password_confirmation' => 'SafePassword123',
        ])->assertRedirect();
        $driver = User::where('email', 'driver@example.com')->firstOrFail();
        $this->assertSame('driver', $driver->role);
        $this->assertGuest();
        $this->post('http://driver.altoquetaxi.test/auth/code', ['code' => $this->sentCode()])->assertRedirect();
        $this->assertAuthenticatedAs($driver);
        $this->assertNotNull($driver->fresh()->driverSettings);
        $this->assertSame('Toyota', $driver->fresh()->driverSettings->vehicle_make);
    }

    public function test_code_cannot_be_used_without_its_pending_session(): void
    {
        $user = User::factory()->create(['password' => 'SafePassword123']);
        $this->post('/login', ['email' => $user->email, 'password' => 'SafePassword123']);
        $code = $this->sentCode();
        session()->forget('password_challenge');
        $this->post('/auth/code', ['code' => $code])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->postJson('/auth/send-code', [])->assertNotFound();
        $this->postJson('/auth/verify-code', [])->assertNotFound();
    }

    public function test_code_expires_after_five_wrong_attempts(): void
    {
        $user = User::factory()->create(['password' => 'SafePassword123']);
        $this->post('/login', ['email' => $user->email, 'password' => 'SafePassword123']);
        $code = $this->sentCode();
        $wrongCode = $code === '000000' ? '000001' : '000000';
        foreach (range(1, 5) as $attempt) {
            $this->post('/auth/code', ['code' => $wrongCode])->assertSessionHasErrors('code');
        }
        $this->post('/auth/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertNotNull(VerificationChallenge::latest('id')->firstOrFail()->consumed_at);
    }

    public function test_changed_password_invalidates_pending_code(): void
    {
        $user = User::factory()->create(['password' => 'SafePassword123']);
        $this->post('/login', ['email' => $user->email, 'password' => 'SafePassword123']);
        $code = $this->sentCode();
        $user->update(['password' => 'NewPassword123']);
        $this->post('/auth/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_expired_code_cannot_authenticate(): void
    {
        $user = User::factory()->create(['password' => 'SafePassword123']);
        $this->post('/login', ['email' => $user->email, 'password' => 'SafePassword123']);
        $code = $this->sentCode();
        VerificationChallenge::latest('id')->firstOrFail()->update(['expires_at' => now()->subSecond()]);
        $this->post('/auth/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_failed_code_delivery_does_not_authenticate(): void
    {
        config()->set('services.resend.key', null);
        $user = User::factory()->create(['password' => 'SafePassword123']);
        $this->post('/login', ['email' => $user->email, 'password' => 'SafePassword123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('verification_challenges', 0);
    }

    public function test_auth_emails_use_the_dedicated_mailer_and_sender(): void
    {
        config()->set('services.verification_code_driver', 'mail');
        config()->set('mail.mailers.altoque_auth', ['transport' => 'array']);
        config()->set('mail.altoque_auth_from', 'no-reply@altoquetaxi.com');
        $user = User::factory()->create();

        $this->assertTrue(app(VerificationCodeDeliveryService::class)->send($user->email, '123456'));
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        $messages = Mail::mailer('altoque_auth')->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        foreach ($messages as $message) {
            $email = $message->getOriginalMessage();
            $this->assertSame('no-reply@altoquetaxi.com', $email->getFrom()[0]->getAddress());
            $this->assertSame($user->email, $email->getTo()[0]->getAddress());
        }
        $this->assertStringContainsString('123456', $messages[0]->getOriginalMessage()->getTextBody());
    }

    public function test_existing_passwordless_user_can_set_a_password_by_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['password' => null]);
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $token = null;
        Notification::assertSentTo($user, AccountPasswordReset::class, function (AccountPasswordReset $notification) use (&$token): bool {
            $token = $notification->token;
            return true;
        });
        $this->post('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'SafePassword123',
            'password_confirmation' => 'SafePassword123',
        ])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertTrue(Hash::check('SafePassword123', $user->fresh()->password));
        $this->post('/login', ['email' => $user->email, 'password' => 'SafePassword123'])
            ->assertRedirect(route('auth.challenge'));
        $this->assertGuest();
        $this->post('/auth/code', ['code' => $this->sentCode()])->assertRedirect(route('altoque'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_map_requests_do_not_exhaust_password_login_limit(): void
    {
        $user = User::factory()->create(['password' => 'SafePassword123']);
        foreach (range(1, 6) as $attempt) {
            $this->getJson('/altoque/api/taxis/nearby')->assertStatus(422);
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'SafePassword123'])
            ->assertRedirect(route('auth.challenge'));
        $this->assertGuest();
    }

    public function test_password_reset_link_works_while_already_signed_in(): void
    {
        $user = User::factory()->create(['password' => null]);
        $token = Password::broker()->createToken($user);
        $this->actingAs($user)
            ->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('Crear contraseña');

        $this->post('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'SafePassword123',
            'password_confirmation' => 'SafePassword123',
        ])->assertOk()->assertSee('Contraseña guardada')->assertSee('Cerrar sesión');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('SafePassword123', $user->fresh()->password));
    }
}
