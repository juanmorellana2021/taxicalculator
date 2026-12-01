<?php

namespace App\Http\Controllers;

use App\Models\FareRecommendation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PreferenceController extends Controller
{
    public function initialize(Request $request): JsonResponse
    {
        $rules = [
            'theme' => ['nullable', 'in:day,night'],
            'circuitLevelSeen' => ['nullable', 'integer', 'between:0,4'],
            'legacyRates' => ['nullable', 'array:baseFare,perKmRate,waitingRate,airportFee,terrainFactor,tripType,fuelFactor,nightMultiplier,waitingMinutes'],
        ];
        if ($request->input('legacyRates') !== null) {
            $rules += FareRecommendation::rules('legacyRates.');
        }
        $data = $request->validate($rules);

        return DB::transaction(function () use ($request, $data): JsonResponse {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $preferences = $user->preferences()->firstOrCreate();
            $recommendation = FareRecommendation::current();
            if ($preferences->theme === null && isset($data['theme'])) {
                $preferences->theme = $data['theme'];
            }
            if ($preferences->circuit_level_seen === null && isset($data['circuitLevelSeen'])) {
                $preferences->circuit_level_seen = $data['circuitLevelSeen'];
            }
            if ($user->role === 'driver' && $preferences->driver_rates === null) {
                $preferences->driver_rates = $data['legacyRates'] ?? $recommendation->rates;
                $preferences->meter_version_seen = $recommendation->meter_version;
            }
            $preferences->save();

            return response()->json([
                'theme' => $preferences->theme,
                'circuitLevelSeen' => $preferences->circuit_level_seen,
                'driverRates' => $user->role === 'driver' ? $preferences->driver_rates : null,
                'meterVersionSeen' => $preferences->meter_version_seen,
                'recommendation' => $recommendation,
            ]);
        });
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'theme' => ['sometimes', 'required', 'in:day,night'],
            'circuit_level_seen' => ['sometimes', 'required', 'integer', 'between:0,4'],
        ]);
        DB::transaction(function () use ($request, $data): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $preferences = $user->preferences()->firstOrCreate();
            if (isset($data['circuit_level_seen'])) {
                $data['circuit_level_seen'] = max($preferences->circuit_level_seen ?? 0, $data['circuit_level_seen']);
            }
            $preferences->update($data);
        });

        return response()->json(['success' => true]);
    }

    public function rates(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'driver', 403);
        $data = $request->validate(FareRecommendation::rules());
        DB::transaction(function () use ($request, $data): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $user->preferences()->firstOrCreate()->update(['driver_rates' => $data]);
        });

        return response()->json(['success' => true]);
    }

    public function meterRecommendation(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'driver', 403);
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'apply' => ['required', 'boolean'],
        ]);

        return DB::transaction(function () use ($request, $data): JsonResponse {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $recommendation = FareRecommendation::query()->lockForUpdate()->findOrFail(1);
            abort_if($recommendation->meter_version !== (int) $data['version'], 409, 'Las tarifas recomendadas cambiaron. Recarga e inténtalo nuevamente.');
            $preferences = $user->preferences()->firstOrCreate();
            abort_if($preferences->driver_rates === null, 409, 'Recarga la página para cargar tus tarifas.');
            if ($data['apply']) {
                $rates = $preferences->driver_rates;
                $rates['baseFare'] = $recommendation->rates['baseFare'];
                $rates['perKmRate'] = $recommendation->rates['perKmRate'];
                $preferences->driver_rates = $rates;
            }
            $preferences->meter_version_seen = $recommendation->meter_version;
            $preferences->save();

            return response()->json(['success' => true, 'driverRates' => $preferences->driver_rates]);
        });
    }
}
