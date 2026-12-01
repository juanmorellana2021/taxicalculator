<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

final class AccountRole
{
    // The driver subdomain selects driver mode; every other host selects passenger mode.
    public static function forRequest(Request $request): string
    {
        $driverDomain = config('altoque_driver.domain');

        return $driverDomain && strcasecmp($request->getHost(), $driverDomain) === 0 ? 'driver' : 'passenger';
    }

    // Stores the mode on the account. Leaving driver mode takes the account offline.
    public static function assign(User $user, string $role): void
    {
        if ($user->role !== $role) {
            $user->role = $role;
            $user->save();
        }

        if ($role === 'driver') {
            $user->driverSettings()->firstOrCreate([], [
                'base_fare' => 8,
                'per_km_rate' => 3.5,
                'waiting_rate' => 0.8,
                'airport_fee' => 10,
                'terrain_factor' => 1.5,
                'trip_type' => 'standard',
                'fuel_factor' => 1.15,
                'night_multiplier' => 1.2,
                'waiting_minutes' => 0,
            ]);

            return;
        }

        $user->driverSettings()->update(['is_available' => false]);
    }
}
