<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CircuitXpEntry extends Model
{
    public const RIDE_COMPLETION_XP = 10;

    public const DRIVER_RIDE_COMPLETION_XP = 1;

    public const DEFAULT_BOARD = 'taxi_hunt';

    protected $fillable = ['user_id', 'ride_request_id', 'board', 'xp', 'reward_key'];

    protected function casts(): array
    {
        return ['xp' => 'integer'];
    }

    public static function levelForXp(int $xp): int
    {
        $level = 0;
        foreach (config('circuit.level_unlock_xp', []) as $unlockLevel => $requiredXp) {
            if ($xp >= $requiredXp) {
                $level = max($level, (int) $unlockLevel);
            }
        }

        return $level;
    }

    public static function xpMultiplierForLevel(int $level): int
    {
        return (int) config('circuit.level_xp_multiplier.'.$level, 1);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rideRequest(): BelongsTo
    {
        return $this->belongsTo(RideRequest::class);
    }
}