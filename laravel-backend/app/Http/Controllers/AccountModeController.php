<?php

namespace App\Http\Controllers;

use App\Models\RideRequest;
use App\Models\FareRecommendation;
use App\Models\User;
use App\Support\AccountRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountModeController extends Controller
{
    public function home(Request $request): Response
    {
        if ($request->user()) {
            AccountRole::assign($request->user(), AccountRole::forRequest($request));
        }

        return response()->view('altoque.index', [
            'recommendation' => FareRecommendation::current(),
            'preferences' => $request->user()?->preferences,
        ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function choose(Request $request): View
    {
        $driverDomain = config('altoque_driver.domain');

        return view('altoque.mode', [
            'currentMode' => AccountRole::forRequest($request),
            'passengerUrl' => rtrim(config('app.url'), '/').'/altoque',
            'driverUrl' => $driverDomain ? $request->getScheme().'://'.$driverDomain.'/altoque' : null,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['mode' => ['required', 'in:driver,passenger']]);
        $userId = $request->user()->id;

        return DB::transaction(function () use ($data, $userId): JsonResponse {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            if ($user->role === $data['mode']) {
                return response()->json(['success' => true, 'mode' => $user->role]);
            }

            $hasOpenRide = RideRequest::query()
                ->whereIn('status', ['requested', 'accepted', 'in_progress'])
                ->where(fn ($query) => $query->where('passenger_id', $userId)->orWhere('driver_id', $userId))
                ->lockForUpdate()
                ->exists();
            abort_if($hasOpenRide, 409, 'Finaliza o cancela tu viaje antes de cambiar de modo.');

            if ($user->role === 'driver') {
                $user->driverSettings()->update([
                    'is_available' => false,
                    'current_latitude' => null,
                    'current_longitude' => null,
                    'location_updated_at' => null,
                ]);
            }

            if ($data['mode'] === 'driver') {
                $user->driverSettings()->firstOrCreate([], [
                    'is_available' => false,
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
            }

            $user->update(['role' => $data['mode']]);

            return response()->json(['success' => true, 'mode' => $user->role]);
        });
    }
}
