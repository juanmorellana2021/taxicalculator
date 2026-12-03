<?php

namespace Tests\Feature;

use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AccountModeTest extends TestCase
{
    use RefreshDatabase;

    private const DRIVER_HOST = 'http://driver.altoquetaxi.test';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('altoque_driver.domain', 'driver.altoquetaxi.test');
    }

    public function test_driver_logging_in_on_main_site_becomes_passenger(): void
    {
        config()->set('services.verification_code_driver', 'resend');
        config()->set('services.resend.key', 'test-key');
        config()->set('services.resend.from', 'login@example.com');
        Http::fake(['https://api.resend.com/emails' => Http::response(['id' => 'test'], 200)]);
        $user = User::factory()->create([
            'role' => 'driver',
            'password' => 'SafePassword123',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'SafePassword123',
        ])->assertRedirect(route('auth.challenge'));
        $code = null;
        Http::assertSent(function (ClientRequest $request) use (&$code): bool {
            preg_match('/\b(\d{6})\b/', $request->data()['text'], $matches);
            $code = $matches[1] ?? null;
            return $code !== null;
        });
        $this->post('/auth/code', ['code' => $code])->assertRedirect(route('altoque'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('passenger', $user->fresh()->role);
    }

    public function test_passenger_logging_in_on_driver_host_becomes_driver_with_settings(): void
    {
        config()->set('services.verification_code_driver', 'resend');
        config()->set('services.resend.key', 'test-key');
        config()->set('services.resend.from', 'login@example.com');
        Http::fake(['https://api.resend.com/emails' => Http::response(['id' => 'test'], 200)]);
        $user = User::factory()->create([
            'role' => 'passenger',
            'password' => 'SafePassword123',
        ]);

        $this->post(self::DRIVER_HOST.'/login', [
            'email' => $user->email,
            'password' => 'SafePassword123',
        ])->assertRedirect();
        $code = null;
        Http::assertSent(function (ClientRequest $request) use (&$code): bool {
            preg_match('/\b(\d{6})\b/', $request->data()['text'], $matches);
            $code = $matches[1] ?? null;
            return $code !== null;
        });
        $this->post(self::DRIVER_HOST.'/auth/code', ['code' => $code])->assertRedirect();

        $user->refresh();
        $this->assertSame('driver', $user->role);
        $this->assertNotNull($user->driverSettings);
    }

    public function test_visiting_main_site_home_switches_driver_to_passenger(): void
    {
        // Driver routes are registered at boot, so the driver link is skipped here.
        config()->set('altoque_driver.domain', null);
        $driver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($driver)
            ->get('/altoque')
            ->assertOk();

        $this->assertSame('passenger', $driver->fresh()->role);
    }

    public function test_visiting_driver_host_home_switches_passenger_to_driver(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($passenger)
            ->get(self::DRIVER_HOST.'/altoque')
            ->assertOk()
            ->assertSee('data-menu-panel="settings"', false);

        $this->assertSame('driver', $passenger->fresh()->role);
    }

    public function test_mode_page_requires_login(): void
    {
        $this->get('/altoque/modo')->assertRedirect(route('login'));
    }

    public function test_mode_page_offers_both_modes(): void
    {
        $user = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($user)
            ->get('/altoque/modo')
            ->assertOk()
            ->assertSee('Pasajero')
            ->assertSee('Conductor')
            ->assertSee(self::DRIVER_HOST.'/altoque', false);
    }

    public function test_mode_page_hides_driver_option_when_driver_host_is_not_configured(): void
    {
        config()->set('altoque_driver.domain', null);
        $user = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($user)
            ->get('/altoque/modo')
            ->assertOk()
            ->assertSee('Pasajero')
            ->assertDontSee('Conductor');
    }

    public function test_mode_api_switches_passenger_to_driver(): void
    {
        $user = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($user)
            ->putJson('/altoque/api/account/mode', ['mode' => 'driver'])
            ->assertOk()
            ->assertJson(['success' => true, 'mode' => 'driver']);

        $user->refresh();
        $this->assertSame('driver', $user->role);
        $this->assertNotNull($user->driverSettings);
    }

    public function test_mode_api_switches_driver_to_passenger_and_clears_availability(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $driver->driverSettings()->create([
            'is_available' => true,
            'current_latitude' => -13.5170,
            'current_longitude' => -71.9780,
            'location_updated_at' => now(),
        ]);

        $this->actingAs($driver)
            ->putJson('/altoque/api/account/mode', ['mode' => 'passenger'])
            ->assertOk()
            ->assertJson(['success' => true, 'mode' => 'passenger']);

        $driver->refresh();
        $this->assertSame('passenger', $driver->role);
        $this->assertFalse((bool) $driver->driverSettings->is_available);
        $this->assertNull($driver->driverSettings->current_latitude);
    }

    public function test_mode_api_rejects_invalid_mode(): void
    {
        $user = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($user)
            ->putJson('/altoque/api/account/mode', ['mode' => 'admin'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mode');

        $this->assertSame('passenger', $user->fresh()->role);
    }

    public function test_mode_api_blocks_switch_while_ride_is_open(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        RideRequest::create([
            'passenger_id' => $passenger->id,
            'pickup_label' => 'Plaza de Armas',
            'destination_label' => 'Aeropuerto Velasco Astete',
            'pickup_latitude' => -13.5167,
            'pickup_longitude' => -71.9786,
            'destination_latitude' => -13.5357,
            'destination_longitude' => -71.9388,
            'distance_km' => '5.40',
            'duration_minutes' => 18,
            'fare_estimate' => '27.50',
            'status' => 'requested',
        ]);

        $this->actingAs($passenger)
            ->putJson('/altoque/api/account/mode', ['mode' => 'driver'])
            ->assertStatus(409);

        $this->assertSame('passenger', $passenger->fresh()->role);
    }

    public function test_mode_api_requires_login(): void
    {
        $this->putJson('/altoque/api/account/mode', ['mode' => 'driver'])
            ->assertUnauthorized();
    }

    public function test_driver_login_page_offers_google_and_registration(): void
    {
        $this->get(self::DRIVER_HOST.'/login')
            ->assertOk()
            ->assertSee(self::DRIVER_HOST.'/auth/google/redirect', false)
            ->assertSee(self::DRIVER_HOST.'/register', false);
    }

    public function test_driver_register_page_is_titled_for_drivers(): void
    {
        $this->get(self::DRIVER_HOST.'/register')
            ->assertOk()
            ->assertSee('Paso 1 de 2')
            ->assertSee('cuenta de conductor.');
    }

    public function test_driver_host_registration_creates_driver_with_settings(): void
    {
        $this->post(self::DRIVER_HOST.'/register', $this->vehicleData() + [
            'name' => 'Driver Test',
            'email' => 'new-driver@example.com',
            'password' => 'SafePassword123',
            'password_confirmation' => 'SafePassword123',
        ])->assertRedirect();

        $user = User::where('email', 'new-driver@example.com')->firstOrFail();
        $this->assertSame('driver', $user->role);
        $this->assertNotNull($user->driverSettings);
    }

    public function test_driver_google_login_uses_driver_callback_url(): void
    {
        $response = $this->get(self::DRIVER_HOST.'/auth/google/redirect');

        $response->assertRedirect();
        $this->assertStringContainsString(
            'redirect_uri='.self::DRIVER_HOST.'/auth/google/callback',
            urldecode($response->headers->get('Location'))
        );
    }
}
