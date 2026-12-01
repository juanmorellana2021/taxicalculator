<?php

namespace App\Services;

use App\Models\CoinEntry;
use App\Models\RideRequest;
use App\Models\UserBadge;

class CircuitRewards
{
    public const PASSENGER_LEVEL_COINS = 20;

    public const DRIVER_RUN_COINS = 10;

    public const DRIVER_BONUS_RUNS = 10;

    public const DRIVER_BONUS_COINS = 50;

    public static function awardForCompletedRide(RideRequest $ride): void
    {
        if (!$ride->is_circuit_ride) {
            return;
        }

        if ($ride->passenger_id) {
            self::grantCoins($ride, $ride->passenger_id, self::PASSENGER_LEVEL_COINS, 'passenger_level', 'passenger_level:'.$ride->circuit_level);
            self::grantBadge($ride->passenger_id, 'copper_first_circuit');
        }

        if (!$ride->driver_id) {
            return;
        }

        self::grantCoins($ride, $ride->driver_id, self::DRIVER_RUN_COINS, 'driver_run', 'driver_run:'.$ride->id);

        $completedRuns = RideRequest::query()
            ->where('driver_id', $ride->driver_id)
            ->where('is_circuit_ride', true)
            ->where('status', 'completed')
            ->count();

        if ($completedRuns >= self::DRIVER_BONUS_RUNS) {
            self::grantBadge($ride->driver_id, 'copper_ten_runs');
            self::grantCoins($ride, $ride->driver_id, self::DRIVER_BONUS_COINS, 'driver_bonus', 'driver_bonus:ten_runs');
        }
    }

    private static function grantCoins(RideRequest $ride, int $userId, int $amount, string $reason, string $rewardKey): void
    {
        CoinEntry::query()->firstOrCreate(
            ['user_id' => $userId, 'reward_key' => $rewardKey],
            ['ride_request_id' => $ride->id, 'amount' => $amount, 'reason' => $reason]
        );
    }

    private static function grantBadge(int $userId, string $badgeKey): void
    {
        UserBadge::query()->firstOrCreate(
            ['user_id' => $userId, 'badge_key' => $badgeKey],
            ['tier' => 'copper', 'awarded_at' => now()]
        );
    }
}
