<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\LegalDocuments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class LegalAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('services.verification_code_driver', 'resend');
        config()->set('services.resend.key', 'test-resend-key');
        config()->set('services.resend.from', 'AlToque <login@example.com>');
        Http::fake(['https://api.resend.com/emails' => Http::response(['id' => 'email-test'], 200)]);
        config()->set('legal', [
            'enabled' => true,
            'enforced' => true,
            'version' => 'test-v1',
            'terms' => 'Test terms, not for production.',
            'privacy' => 'Test privacy notice, not for production.',
        ]);
    }

    public function test_passenger_must_explicitly_accept_current_documents_before_using_the_app(): void
    {
        $user = User::factory()->create(['role' => 'passenger']);
        $this->get('/register')->assertOk()->assertSee('/privacidad');
        $this->get('/privacidad')->assertOk()->assertSee('Test privacy notice');
        $this->actingAs($user)->get('/altoque')->assertRedirect(route('legal.acceptance'));
        $this->getJson('/altoque/api/wallet')->assertForbidden();
        $this->get('/acuerdos')->assertOk()->assertSee('Test terms')->assertSee('Test privacy notice');
        $this->post('/acuerdos', ['fingerprint' => LegalDocuments::fingerprint()])->assertSessionHasErrors('accepted');
        $this->assertDatabaseCount('legal_acceptances', 0);
        $this->post('/acuerdos', ['fingerprint' => LegalDocuments::fingerprint(), 'accepted' => '1'])
            ->assertRedirect(route('altoque'));
        $this->assertDatabaseHas('legal_acceptances', [
            'user_id' => $user->id, 'version' => 'test-v1',
            'terms' => 'Test terms, not for production.',
        ]);
        $this->get('/altoque')->assertOk();
        $this->getJson('/altoque/api/wallet')->assertOk();
    }

    public function test_changed_documents_require_review_and_preserve_the_old_record(): void
    {
        $user = User::factory()->create(['role' => 'passenger']);
        $old = LegalDocuments::fingerprint();
        $this->actingAs($user)->post('/acuerdos', ['fingerprint' => $old, 'accepted' => '1'])->assertRedirect();
        config()->set('legal.terms', 'Changed test terms.');
        $this->get('/altoque')->assertRedirect(route('legal.acceptance'));
        $this->post('/acuerdos', ['fingerprint' => $old, 'accepted' => '1'])->assertSessionHasErrors('accepted');
        $this->post('/acuerdos', ['fingerprint' => LegalDocuments::fingerprint(), 'accepted' => '1'])->assertRedirect();
        $this->assertDatabaseCount('legal_acceptances', 2);
    }

    public function test_driver_completes_vehicle_and_license_before_acceptance(): void
    {
        config()->set('altoque_driver.domain', 'driver.altoquetaxi.test');
        $driver = User::factory()->create(['role' => 'driver']);
        $host = 'http://driver.altoquetaxi.test';
        $this->actingAs($driver)->get($host.'/altoque')->assertRedirect(route('altoque.vehicle.edit'));
        $this->post($host.'/acuerdos', ['fingerprint' => LegalDocuments::fingerprint(), 'accepted' => '1'])
            ->assertRedirect(route('altoque.vehicle.edit'));
        $this->put($host.'/altoque/vehiculo', $this->vehicleData())->assertRedirect();
        $this->get($host.'/altoque')->assertRedirect(route('altoque.documents'));
        $this->submitLicense($driver);
        $this->get($host.'/altoque')->assertRedirect(route('legal.acceptance'));
        $this->get($host.'/acuerdos')->assertOk();
    }

    public function test_new_google_user_accepts_by_continuing(): void
    {
        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getEmail')->andReturn('google@example.test');
        $googleUser->shouldReceive('getName')->andReturn('Google User');
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')->assertRedirect(route('altoque'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('legal_acceptances', ['version' => 'test-v1']);
        $this->get('/altoque')->assertOk();
    }

    public function test_missing_documents_fail_closed_when_enabled(): void
    {
        config()->set('legal.terms', null);
        $this->get('/register')->assertStatus(503);
        $this->actingAs(User::factory()->create())->get('/altoque')->assertStatus(503);
    }

    public function test_disabled_gate_preserves_existing_access_without_documents(): void
    {
        config()->set('legal.enabled', false);
        config()->set('legal.terms', null);
        $this->actingAs(User::factory()->create(['role' => 'passenger']))->get('/altoque')->assertOk();
    }

    public function test_existing_user_sees_a_popup_and_one_click_accepts(): void
    {
        config()->set('legal.enforced', false);
        $user = User::factory()->create(['role' => 'passenger']);
        $this->actingAs($user)->get('/altoque')->assertOk()->assertSee('legal-modal-title')->assertSee('Acepto');
        $this->post('/acuerdos', ['fingerprint' => LegalDocuments::fingerprint(), 'accepted' => '1'])->assertRedirect(route('altoque'));
        $this->get('/altoque')->assertOk()->assertDontSee('legal-modal-title');
    }
    public function test_registration_requires_and_records_acceptance(): void
    {
        $data = [
            'name' => 'New Rider', 'email' => 'rider@example.test',
            'password' => 'Str0ngPassword!23', 'password_confirmation' => 'Str0ngPassword!23',
        ];
        $this->get('/terminos')->assertOk()->assertSee('Test terms');
        $this->post('/register', $data)->assertSessionHasErrors('legal_accepted');
        $this->assertDatabaseCount('users', 0);

        $this->post('/register', $data + ['legal_accepted' => '1'])->assertRedirect(route('auth.challenge'));
        $this->assertDatabaseHas('legal_acceptances', ['version' => 'test-v1']);
    }
}