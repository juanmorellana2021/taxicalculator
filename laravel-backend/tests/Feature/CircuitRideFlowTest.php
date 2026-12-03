<?php

namespace Tests\Feature;

use App\Models\CircuitXpEntry;
use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CircuitRideFlowTest extends TestCase
{
    use RefreshDatabase;

    private function ridePayload(): array
    {
        return [
            'pickup_label' => 'Plaza de Armas',
            'destination_label' => 'Aeropuerto',
            'pickup_latitude' => -13.5167,
            'pickup_longitude' => -71.9786,
            'destination_latitude' => -13.5357,
            'destination_longitude' => -71.9388,
            'distance_km' => 5.4,
            'duration_minutes' => 18,
            'fare_estimate' => 48.72,
            'fare_version' => 1,
        ];
    }

    private function onlineDriver(): User
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $driver->driverSettings()->create($this->vehicleData() + [
            'is_available' => true,
            'current_latitude' => -13.517,
            'current_longitude' => -71.978,
            'location_updated_at' => now(),
        ]);
        $this->submitLicense($driver);

        return $driver;
    }

    private function joinBoard(User $user, string $board): void
    {
        $this->actingAs($user)->putJson('/altoque/api/circuit', ['board' => $board])->assertOk();
    }

    private function grantXp(User $user, int $xp): void
    {
        CircuitXpEntry::create([
            'user_id' => $user->id,
            'ride_request_id' => RideRequest::create($this->ridePayload() + [
                'passenger_id' => $user->id,
                'status' => 'completed',
                'completed_at' => now(),
            ])->id,
            'board' => 'taxi_hunt',
            'xp' => $xp,
            'reward_key' => 'ride',
        ]);
    }

    public function test_opted_in_passenger_and_driver_earn_xp_once_on_completed_ride(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $this->joinBoard($passenger, 'taxi_hunt');
        $this->joinBoard($driver, 'taxi_hunt');

        $rideResponse = $this->actingAs($passenger)->postJson('/altoque/api/rides', $this->ridePayload())
            ->assertCreated()
            ->assertJsonPath('ride.status', 'requested');
        $rideId = $rideResponse->json('ride.id');
        $this->assertDatabaseHas('ride_requests', ['id' => $rideId, 'passenger_circuit_board' => 'taxi_hunt']);

        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/accept")
            ->assertOk();
        $this->assertDatabaseHas('ride_requests', ['id' => $rideId, 'driver_circuit_board' => 'taxi_hunt']);
        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/start")->assertOk();
        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/complete")
            ->assertOk()
            ->assertJsonPath('circuit_xp_earned', CircuitXpEntry::DRIVER_RIDE_COMPLETION_XP);

        $this->assertDatabaseHas('circuit_xp_entries', [
            'user_id' => $passenger->id,
            'ride_request_id' => $rideId,
            'board' => 'taxi_hunt',
            'xp' => CircuitXpEntry::RIDE_COMPLETION_XP,
        ]);
        $this->assertDatabaseHas('circuit_xp_entries', [
            'user_id' => $driver->id,
            'ride_request_id' => $rideId,
            'board' => 'taxi_hunt',
            'xp' => CircuitXpEntry::DRIVER_RIDE_COMPLETION_XP,
        ]);
        $this->actingAs($passenger)->getJson('/altoque/api/circuit')
            ->assertOk()
            ->assertJsonPath('boards.taxi_hunt.xp', CircuitXpEntry::RIDE_COMPLETION_XP)
            ->assertJsonPath('boards.city_control.xp', 0);
        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/complete")->assertStatus(409);
        $this->assertDatabaseCount('circuit_xp_entries', 2);
    }

    public function test_rides_earn_xp_every_ride_even_when_players_joined_after_the_request(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $rideResponse = $this->actingAs($passenger)->postJson('/altoque/api/rides', $this->ridePayload())->assertCreated();
        $rideId = $rideResponse->json('ride.id');

        $this->joinBoard($passenger, 'taxi_hunt');
        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/accept")->assertOk();
        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/start")->assertOk();
        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/complete")
            ->assertOk()
            ->assertJsonPath('circuit_xp_earned', CircuitXpEntry::DRIVER_RIDE_COMPLETION_XP);

        $this->assertDatabaseHas('circuit_xp_entries', [
            'user_id' => $passenger->id,
            'ride_request_id' => $rideId,
            'board' => 'taxi_hunt',
            'xp' => CircuitXpEntry::RIDE_COMPLETION_XP,
        ]);
        $this->assertDatabaseHas('circuit_xp_entries', [
            'user_id' => $driver->id,
            'ride_request_id' => $rideId,
            'board' => 'taxi_hunt',
            'xp' => CircuitXpEntry::DRIVER_RIDE_COMPLETION_XP,
        ]);
    }

    public function test_circuit_participation_is_optional_and_board_names_are_validated(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($passenger)->getJson('/altoque/api/circuit')
            ->assertOk()
            ->assertJsonPath('enabled', false);
        $this->actingAs($passenger)->putJson('/altoque/api/circuit', ['board' => 'unknown'])
            ->assertUnprocessable();
        $this->actingAs($passenger)->putJson('/altoque/api/circuit', ['board' => 'circuit_trials'])
            ->assertUnprocessable();
        $this->joinBoard($passenger, 'taxi_hunt');
        $this->actingAs($passenger)->deleteJson('/altoque/api/circuit')
            ->assertOk()
            ->assertJsonPath('circuit.enabled', false);
    }

    public function test_circuit_ride_uses_level_stop_count_and_awards_each_stop_once(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $this->joinBoard($passenger, 'taxi_hunt');
        $this->joinBoard($driver, 'taxi_hunt');
        $this->grantXp($passenger, 1000);

        $rideResponse = $this->actingAs($passenger)->postJson('/altoque/api/rides', $this->ridePayload() + [
            'is_circuit_ride' => true,
            'circuit_level' => 1,
        ])->assertCreated();
        $rideId = $rideResponse->json('ride.id');
        $stops = $rideResponse->json('ride.circuit_stops');

        $this->assertCount(2, $stops);
        $this->assertSame('qorikancha', $stops[0]['key']);
        $this->assertSame('sacsayhuaman', $stops[1]['key']);
        $this->assertSame('Plaza de Armas', $rideResponse->json('ride.destination_label'));

        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/accept")->assertOk();
        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/start")->assertOk();
        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/complete")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Completa todas las paradas del circuito antes de finalizar.');

        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/circuit-stops/sacsayhuaman/check-in")
            ->assertStatus(409);

        foreach ($stops as $index => $stop) {
            $driver->driverSettings()->update([
                'current_latitude' => $stop['latitude'],
                'current_longitude' => $stop['longitude'],
                'location_updated_at' => now(),
            ]);
            $this->actingAs($driver)
                ->postJson("/altoque/api/rides/{$rideId}/circuit-stops/{$stop['key']}/check-in")
                ->assertOk()
                ->assertJsonPath('ride.circuit_stops_completed', $index + 1)
                ->assertJsonPath('circuit_xp_earned', 10);
        }

        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/circuit-stops/sacsayhuaman/check-in")
            ->assertStatus(409);
        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/complete")
            ->assertOk()
            ->assertJsonPath('circuit_xp_earned', CircuitXpEntry::DRIVER_RIDE_COMPLETION_XP);

        $this->assertDatabaseCount('circuit_xp_entries', 7);
        $this->assertSame(20, (int) \App\Models\CoinEntry::query()->where('user_id', $passenger->id)->sum('amount'));
        $this->assertDatabaseHas('circuit_xp_entries', [
            'user_id' => $passenger->id,
            'ride_request_id' => $rideId,
            'reward_key' => 'stop:qorikancha',
            'xp' => 10,
        ]);
    }

    public function test_level_two_circuit_is_locked_until_player_reaches_level_two(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $this->joinBoard($passenger, 'taxi_hunt');
        $this->actingAs($passenger)->postJson('/altoque/api/rides', $this->ridePayload() + [
            'is_circuit_ride' => true,
            'circuit_level' => 2,
        ])->assertUnprocessable();

        CircuitXpEntry::create([
            'user_id' => $passenger->id,
            'ride_request_id' => RideRequest::create($this->ridePayload() + [
                'passenger_id' => $passenger->id,
                'status' => 'completed',
                'completed_at' => now(),
            ])->id,
            'board' => 'taxi_hunt',
            'xp' => 1100,
            'reward_key' => 'ride',
        ]);

        $rideResponse = $this->actingAs($passenger)->postJson('/altoque/api/rides', $this->ridePayload() + [
            'is_circuit_ride' => true,
            'circuit_level' => 2,
        ])->assertCreated();
        $this->assertCount(3, $rideResponse->json('ride.circuit_stops'));
    }

    public function test_first_circuit_requires_ten_xp_and_multipliers_scale_by_level(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $this->joinBoard($passenger, 'taxi_hunt');
        $this->grantXp($passenger, 900);

        $this->actingAs($passenger)->postJson('/altoque/api/rides', $this->ridePayload() + [
            'is_circuit_ride' => true,
            'circuit_level' => 1,
        ])->assertUnprocessable();

        $this->grantXp($passenger, 100);

        $this->actingAs($passenger)->postJson('/altoque/api/rides', $this->ridePayload() + [
            'is_circuit_ride' => true,
            'circuit_level' => 1,
        ])->assertCreated();

        $this->assertSame(0, CircuitXpEntry::levelForXp(999));
        $this->assertSame(1, CircuitXpEntry::levelForXp(1000));
        $this->assertSame(2, CircuitXpEntry::levelForXp(1100));
        $this->assertSame(3, CircuitXpEntry::levelForXp(1200));
        $this->assertSame(1, CircuitXpEntry::xpMultiplierForLevel(1));
        $this->assertSame(2, CircuitXpEntry::xpMultiplierForLevel(2));
        $this->assertSame(3, CircuitXpEntry::xpMultiplierForLevel(3));
    }
}