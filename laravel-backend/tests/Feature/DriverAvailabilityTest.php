<?php

namespace Tests\Feature;

use App\Models\DriverDocument;
use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_change_driver_availability(): void
    {
        $this->postJson('/altoque/api/driver/availability', [
            'is_available' => true,
            'latitude' => -13.53195,
            'longitude' => -71.96746,
        ])->assertUnauthorized();
    }

    public function test_driver_can_go_online_and_offline_and_offline_clears_shared_location(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $driver->driverSettings()->create($this->vehicleData());
        $this->submitLicense($driver);

        $this->actingAs($driver)
            ->postJson('/altoque/api/driver/availability', [
                'is_available' => true,
                'latitude' => -13.53195,
                'longitude' => -71.96746,
            ])
            ->assertOk()
            ->assertJsonPath('is_available', true);

        $this->assertDatabaseHas('driver_settings', [
            'user_id' => $driver->id,
            'is_available' => 1,
        ]);
        $settings = $driver->driverSettings()->firstOrFail();
        $this->assertEqualsWithDelta(-13.53195, (float) $settings->current_latitude, 0.0000001);
        $this->assertEqualsWithDelta(-71.96746, (float) $settings->current_longitude, 0.0000001);

        $this->actingAs($driver)
            ->postJson('/altoque/api/driver/availability', ['is_available' => false])
            ->assertOk()
            ->assertJsonPath('is_available', false);

        $this->assertDatabaseHas('driver_settings', [
            'user_id' => $driver->id,
            'is_available' => 0,
            'current_latitude' => null,
            'current_longitude' => null,
            'location_updated_at' => null,
        ]);
    }

    public function test_nearby_endpoint_returns_only_fresh_available_drivers_with_rounded_coordinates(): void
    {
        $availableDriver = User::factory()->create(['role' => 'driver']);
        $availableDriver->driverSettings()->create($this->vehicleData() + [
            'is_available' => true,
            'current_latitude' => -13.53195,
            'current_longitude' => -71.96746,
            'location_updated_at' => now(),
        ]);
        $this->submitLicense($availableDriver);

        $offlineDriver = User::factory()->create(['role' => 'driver']);
        $offlineDriver->driverSettings()->create([
            'is_available' => false,
            'current_latitude' => -13.53205,
            'current_longitude' => -71.96756,
            'location_updated_at' => now(),
        ]);

        $staleDriver = User::factory()->create(['role' => 'driver']);
        $staleDriver->driverSettings()->create([
            'is_available' => true,
            'current_latitude' => -13.53215,
            'current_longitude' => -71.96766,
            'location_updated_at' => now()->subMinute(),
        ]);

        $this->getJson('/altoque/api/taxis/nearby?latitude=-13.53195&longitude=-71.96746')
            ->assertOk()
            ->assertJsonCount(1, 'taxis')
            ->assertJsonPath('taxis.0.latitude', -13.532)
            ->assertJsonPath('taxis.0.longitude', -71.967);
    }

    public function test_submitted_license_is_required_for_new_work_but_not_for_an_active_ride(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $driver->driverSettings()->create($this->vehicleData() + [
            'is_available' => true,
            'current_latitude' => -13.517,
            'current_longitude' => -71.978,
            'location_updated_at' => now(),
        ]);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $ride = RideRequest::create([
            'passenger_id' => $passenger->id,
            'pickup_label' => 'Plaza', 'destination_label' => 'Aeropuerto',
            'pickup_latitude' => -13.517, 'pickup_longitude' => -71.978,
            'destination_latitude' => -13.535, 'destination_longitude' => -71.938,
            'distance_km' => 5.4, 'duration_minutes' => 18, 'fare_estimate' => 20,
            'status' => 'requested',
        ]);
        $this->actingAs($driver)->getJson('/altoque/api/driver/availability')->assertJsonPath('is_available', false);
        $this->postJson('/altoque/api/driver/availability', [
            'is_available' => true, 'latitude' => -13.517, 'longitude' => -71.978,
        ])->assertStatus(422)->assertJsonPath('message', 'Sube tu licencia de conducir para estar disponible.');
        $this->postJson('/altoque/api/driver/location', ['latitude' => -13.517, 'longitude' => -71.978])->assertStatus(409);
        $this->getJson('/altoque/api/rides/nearby')->assertJsonCount(0, 'rides');
        $this->postJson("/altoque/api/rides/{$ride->id}/accept")->assertStatus(409);
        $this->postJson("/altoque/api/rides/{$ride->id}/offers/driver", ['amount' => 20])->assertStatus(409);
        $this->actingAs($passenger)->getJson('/altoque/api/taxis/nearby?latitude=-13.517&longitude=-71.978')->assertJsonCount(0, 'taxis');

        $license = $this->submitLicense($driver);
        $this->actingAs($driver)->getJson('/altoque/api/rides/nearby')->assertJsonCount(1, 'rides');
        $license->update(['status' => DriverDocument::STATUS_APPROVED]);
        $this->getJson('/altoque/api/rides/nearby')->assertJsonCount(1, 'rides');
        $license->update(['status' => DriverDocument::STATUS_REJECTED]);
        $this->getJson('/altoque/api/rides/nearby')->assertJsonCount(0, 'rides');
        $this->postJson("/altoque/api/rides/{$ride->id}/accept")->assertStatus(409);

        $ride->update(['driver_id' => $driver->id, 'status' => 'accepted', 'accepted_at' => now()]);
        $this->getJson('/altoque/api/driver/availability')->assertJsonPath('is_available', true);
        $this->postJson('/altoque/api/driver/location', ['latitude' => -13.517, 'longitude' => -71.978])->assertOk();
        $this->postJson("/altoque/api/rides/{$ride->id}/start")->assertOk();
        $this->postJson("/altoque/api/rides/{$ride->id}/complete")->assertOk();
    }
}
