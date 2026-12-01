<?php

namespace Tests\Feature;

use App\Models\FareRecommendation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FareAndPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_update_recommendations_and_meter_version_changes_only_for_meter_rates(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $driver = User::factory()->create(['role' => 'driver']);
        $rates = FareRecommendation::current()->rates;
        $rates['baseFare'] = 11;

        $this->actingAs($driver)->put('/admin/tarifas', $rates)->assertForbidden();
        $this->actingAs($admin)->get('/admin/tarifas')->assertOk()
            ->assertSee('name="baseFare"', false)
            ->assertSee('name="perKmRate"', false)
            ->assertSee('name="waitingRate"', false)
            ->assertSee('name="waitingMinutes"', false)
            ->assertSee('name="airportFee"', false)
            ->assertSee('name="terrainFactor"', false)
            ->assertSee('name="tripType"', false)
            ->assertSee('name="fuelFactor"', false)
            ->assertSee('name="nightMultiplier"', false);
        $this->actingAs($admin)->put('/admin/tarifas', $rates)->assertRedirect('/admin/tarifas');
        $this->assertSame(2, FareRecommendation::current()->version);
        $this->assertSame(2, FareRecommendation::current()->meter_version);

        $rates['waitingRate'] = 2;
        $this->actingAs($admin)->put('/admin/tarifas', $rates)->assertRedirect();
        $this->assertSame(3, FareRecommendation::current()->version);
        $this->assertSame(2, FareRecommendation::current()->meter_version);
        $rates['perKmRate'] = -1;
        $this->actingAs($admin)->put('/admin/tarifas', $rates)->assertSessionHasErrors('perKmRate');
        $this->assertSame(3, FareRecommendation::current()->version);
    }

    public function test_legacy_rates_and_preferences_are_imported_once_per_account(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $other = User::factory()->create(['role' => 'driver']);
        $rates = FareRecommendation::current()->rates;
        $rates['baseFare'] = 14;
        $this->actingAs($driver)->postJson('/altoque/api/preferences/initialize', [
            'theme' => 'night', 'circuitLevelSeen' => 2, 'legacyRates' => $rates,
        ])->assertOk()->assertJsonPath('driverRates.baseFare', 14)->assertJsonPath('theme', 'night');

        $rates['baseFare'] = 25;
        $this->actingAs($driver)->postJson('/altoque/api/preferences/initialize', [
            'theme' => 'day', 'legacyRates' => $rates,
        ])->assertOk()->assertJsonPath('driverRates.baseFare', 14)->assertJsonPath('theme', 'night');
        $this->actingAs($other)->postJson('/altoque/api/preferences/initialize', [])
            ->assertOk()->assertJsonPath('driverRates.baseFare', 8);

        $this->actingAs($driver)->putJson('/altoque/api/preferences', ['theme' => 'day', 'circuit_level_seen' => 3])->assertOk();
        $this->actingAs($driver)->postJson('/altoque/api/preferences/initialize', [])
            ->assertOk()->assertJsonPath('theme', 'day')->assertJsonPath('circuitLevelSeen', 3);
        $this->actingAs($driver)->putJson('/altoque/api/preferences', ['circuit_level_seen' => 1])->assertOk();
        $this->actingAs($driver)->postJson('/altoque/api/preferences/initialize', [])
            ->assertOk()->assertJsonPath('circuitLevelSeen', 3);
    }

    public function test_driver_can_keep_or_apply_new_meter_recommendation_without_changing_other_rates(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $this->actingAs($driver)->postJson('/altoque/api/preferences/initialize', [])->assertOk();
        $recommendation = FareRecommendation::current();
        $rates = $recommendation->rates;
        $rates['baseFare'] = 15;
        $rates['perKmRate'] = 5;
        $recommendation->update(['rates' => $rates, 'meter_version' => 2]);

        $this->actingAs($driver)->postJson('/altoque/api/preferences/meter-recommendation', ['version' => 1, 'apply' => true])->assertStatus(409);
        $this->actingAs($driver)->postJson('/altoque/api/preferences/meter-recommendation', ['version' => 2, 'apply' => false])
            ->assertOk()->assertJsonPath('driverRates.baseFare', 8);
        $this->actingAs($driver)->postJson('/altoque/api/preferences/meter-recommendation', ['version' => 2, 'apply' => true])
            ->assertOk()->assertJsonPath('driverRates.baseFare', 15)->assertJsonPath('driverRates.perKmRate', 5)
            ->assertJsonPath('driverRates.terrainFactor', 1.5);

        $passenger = User::factory()->create(['role' => 'passenger']);
        $this->actingAs($passenger)->putJson('/altoque/api/preferences/rates', $rates)->assertForbidden();
    }

    public function test_ride_request_uses_current_server_quote_and_rejects_stale_or_altered_prices(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $this->getJson('/altoque/api/fare-quote?distance=5.40&version=1')
            ->assertOk()->assertJsonPath('fare', 48.72);
        $payload = [
            'pickup_label' => 'Plaza', 'destination_label' => 'Aeropuerto',
            'pickup_latitude' => -13.5, 'pickup_longitude' => -71.9,
            'destination_latitude' => -13.6, 'destination_longitude' => -71.8,
            'distance_km' => 5.4, 'duration_minutes' => 18, 'fare_estimate' => 10,
            'fare_version' => 1,
        ];
        $this->actingAs($passenger)->postJson('/altoque/api/rides', $payload)->assertStatus(409);
        $payload['fare_estimate'] = 48.72;
        $payload['fare_version'] = 2;
        $this->actingAs($passenger)->postJson('/altoque/api/rides', $payload)->assertStatus(409);
        $payload['fare_version'] = 1;
        $this->actingAs($passenger)->postJson('/altoque/api/rides', $payload)
            ->assertCreated()->assertJsonPath('ride.fare_estimate', '48.72');
    }
}
