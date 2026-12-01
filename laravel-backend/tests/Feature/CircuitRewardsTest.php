<?php

namespace Tests\Feature;

use App\Models\CoinEntry;
use App\Models\RideRequest;
use App\Models\User;
use App\Services\CircuitRewards;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CircuitRewardsTest extends TestCase
{
    use RefreshDatabase;

    private function completedCircuitRide(User $passenger, User $driver, int $level = 1): RideRequest
    {
        return RideRequest::create([
            'passenger_id' => $passenger->id,
            'driver_id' => $driver->id,
            'pickup_label' => 'Plaza de Armas',
            'destination_label' => 'Plaza de Armas',
            'pickup_latitude' => -13.5167,
            'pickup_longitude' => -71.9786,
            'destination_latitude' => -13.5167,
            'destination_longitude' => -71.9786,
            'distance_km' => 5.4,
            'duration_minutes' => 18,
            'fare_estimate' => 27.5,
            'is_circuit_ride' => true,
            'circuit_level' => $level,
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    private function coinsFor(User $user): int
    {
        return (int) CoinEntry::query()->where('user_id', $user->id)->sum('amount');
    }

    public function test_passenger_gets_twenty_coins_once_per_level_and_copper_first_badge(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = User::factory()->create(['role' => 'driver']);

        $ride = $this->completedCircuitRide($passenger, $driver, 1);
        CircuitRewards::awardForCompletedRide($ride);
        CircuitRewards::awardForCompletedRide($ride);
        $this->assertSame(20, $this->coinsFor($passenger));

        CircuitRewards::awardForCompletedRide($this->completedCircuitRide($passenger, $driver, 2));
        $this->assertSame(40, $this->coinsFor($passenger));

        $this->assertDatabaseHas('user_badges', ['user_id' => $passenger->id, 'badge_key' => 'copper_first_circuit']);
    }

    public function test_driver_earns_per_run_and_gets_copper_bonus_after_ten_runs(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = User::factory()->create(['role' => 'driver']);

        for ($run = 1; $run <= 9; $run++) {
            CircuitRewards::awardForCompletedRide($this->completedCircuitRide($passenger, $driver));
        }
        $this->assertSame(90, $this->coinsFor($driver));
        $this->assertDatabaseMissing('user_badges', ['user_id' => $driver->id, 'badge_key' => 'copper_ten_runs']);

        CircuitRewards::awardForCompletedRide($this->completedCircuitRide($passenger, $driver));
        $this->assertSame(150, $this->coinsFor($driver));
        $this->assertDatabaseHas('user_badges', ['user_id' => $driver->id, 'badge_key' => 'copper_ten_runs']);
    }
}
