<?php

namespace Tests\Feature;

use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RideRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    private function ridePayload(array $overrides = []): array
    {
        return array_merge([
            'pickup_label' => 'Plaza de Armas',
            'destination_label' => 'Aeropuerto Velasco Astete',
            'pickup_latitude' => -13.5167,
            'pickup_longitude' => -71.9786,
            'destination_latitude' => -13.5357,
            'destination_longitude' => -71.9388,
            'distance_km' => '5.40',
            'duration_minutes' => 18,
            'fare_estimate' => '48.72',
            'fare_version' => 1,
        ], $overrides);
    }

    private function onlineDriver(array $overrides = []): User
    {
        $driver = User::factory()->create(['role' => 'driver'] + $overrides);
        $driver->driverSettings()->create($this->vehicleData() + [
            'is_available' => true,
            'current_latitude' => -13.5170,
            'current_longitude' => -71.9780,
            'location_updated_at' => now(),
        ]);
        $this->submitLicense($driver);

        return $driver;
    }

    public function test_only_passengers_can_request_rides_and_guests_are_blocked(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->postJson('/altoque/api/rides', $this->ridePayload())->assertUnauthorized();
        $this->actingAs($driver)->postJson('/altoque/api/rides', $this->ridePayload())->assertForbidden();
        $this->actingAs($passenger)->postJson('/altoque/api/rides', $this->ridePayload())
            ->assertCreated()
            ->assertJsonPath('ride.status', 'requested');
    }

    public function test_nearby_driver_can_accept_but_second_driver_cannot(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $firstDriver = $this->onlineDriver();
        $secondDriver = $this->onlineDriver();
        $ride = RideRequest::create($this->ridePayload() + ['passenger_id' => $passenger->id, 'status' => 'requested']);

        $this->actingAs($firstDriver)->getJson('/altoque/api/rides/nearby')
            ->assertOk()
            ->assertJsonCount(1, 'rides');
        $this->actingAs($firstDriver)->postJson("/altoque/api/rides/{$ride->id}/accept")
            ->assertOk()
            ->assertJsonPath('ride.status', 'accepted');
        $this->actingAs($secondDriver)->postJson("/altoque/api/rides/{$ride->id}/accept")
            ->assertStatus(409);

        $this->assertDatabaseHas('ride_requests', ['id' => $ride->id, 'driver_id' => $firstDriver->id, 'status' => 'accepted']);
    }

    public function test_chat_is_limited_to_assigned_passenger_and_driver(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $outsider = User::factory()->create(['role' => 'passenger']);
        $ride = RideRequest::create($this->ridePayload() + [
            'passenger_id' => $passenger->id,
            'driver_id' => $driver->id,
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);

        $this->actingAs($passenger)->postJson("/altoque/api/rides/{$ride->id}/messages", ['body' => 'Estoy en la puerta'])
            ->assertCreated();
        $this->actingAs($driver)->getJson("/altoque/api/rides/{$ride->id}/messages")
            ->assertOk()
            ->assertJsonPath('messages.0.body', 'Estoy en la puerta');
        $this->actingAs($outsider)->getJson("/altoque/api/rides/{$ride->id}/messages")
            ->assertNotFound();
    }

    public function test_driver_location_is_only_returned_after_assignment_to_that_ride(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $ride = RideRequest::create($this->ridePayload() + ['passenger_id' => $passenger->id, 'status' => 'requested']);

        $this->actingAs($passenger)->getJson('/altoque/api/rides/active')
            ->assertOk()
            ->assertJsonPath('ride.driver_location', null);

        $this->actingAs($driver)->postJson("/altoque/api/rides/{$ride->id}/accept")->assertOk();
        $this->actingAs($passenger)->getJson('/altoque/api/rides/active')
            ->assertOk()
            ->assertJsonPath('ride.driver_location.latitude', -13.517);
    }
}
