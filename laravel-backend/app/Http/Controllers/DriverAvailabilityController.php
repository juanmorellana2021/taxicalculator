<?php

namespace App\Http\Controllers;

use App\Models\DriverSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DriverAvailabilityController extends Controller
{
    private const LOCATION_FRESHNESS_SECONDS = 45;
    private const SEARCH_RADIUS_KM = 15;

    public function status(Request $request): JsonResponse
    {
        $settings = $this->driverSettings($request);
        $eligible = $settings->hasVehicleDetails() && $request->user()->hasSubmittedLicense();
        $canShareActiveRide = $settings->is_available && !$eligible
            && $request->user()->driverRideRequests()->whereIn('status', ['accepted', 'in_progress'])->exists();

        return response()->json([
            'is_available' => $settings->is_available && ($eligible || $canShareActiveRide),
            'location_updated_at' => $settings->location_updated_at,
        ]);
    }

    public function setAvailability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'is_available' => ['required', 'boolean'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $settings = $this->driverSettings($request);

        if ($data['is_available']) {
            if (!$settings->hasVehicleDetails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Completa los datos de tu vehículo para estar disponible.',
                ], 422);
            }
            if (!$request->user()->hasSubmittedLicense()
                && !$request->user()->driverRideRequests()->whereIn('status', ['accepted', 'in_progress'])->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sube tu licencia de conducir para estar disponible.',
                ], 422);
            }
            if (!isset($data['latitude'], $data['longitude'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Se requiere una ubicación GPS para aparecer como disponible.',
                ], 422);
            }

            $settings->forceFill([
                'is_available' => true,
                'current_latitude' => $data['latitude'],
                'current_longitude' => $data['longitude'],
                'location_updated_at' => now(),
            ])->save();
        } else {
            $settings->forceFill([
                'is_available' => false,
                'current_latitude' => null,
                'current_longitude' => null,
                'location_updated_at' => null,
            ])->save();
        }

        return response()->json([
            'success' => true,
            'is_available' => $settings->is_available,
            'message' => $settings->is_available
                ? 'Ahora apareces como disponible.'
                : 'Dejaste de compartir tu ubicación.',
        ]);
    }

    public function updateLocation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $settings = $this->driverSettings($request);
        if (!$settings->is_available) {
            return response()->json(['success' => false, 'message' => 'Activa la disponibilidad primero.'], 409);
        }
        if (!$request->user()->hasSubmittedLicense()
            && !$request->user()->driverRideRequests()->whereIn('status', ['accepted', 'in_progress'])->exists()) {
            return response()->json(['success' => false, 'message' => 'Sube tu licencia de conducir para estar disponible.'], 409);
        }

        $settings->forceFill([
            'current_latitude' => $data['latitude'],
            'current_longitude' => $data['longitude'],
            'location_updated_at' => now(),
        ])->save();

        return response()->json(['success' => true]);
    }

    public function nearby(Request $request): JsonResponse
    {
        $center = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $latitude = (float) $center['latitude'];
        $longitude = (float) $center['longitude'];
        $latitudeDelta = self::SEARCH_RADIUS_KM / 111;
        $longitudeDelta = min(180, self::SEARCH_RADIUS_KM / max(0.01, 111 * cos(deg2rad($latitude))));

        $taxis = DriverSetting::query()
            ->where('is_available', true)
            ->whereNotNull('vehicle_year')
            ->whereNotNull('vehicle_type')->where('vehicle_type', '!=', '')
            ->whereNotNull('vehicle_make')->where('vehicle_make', '!=', '')
            ->whereNotNull('vehicle_model')->where('vehicle_model', '!=', '')
            ->whereNotNull('vehicle_color')->where('vehicle_color', '!=', '')
            ->when($request->user(), fn ($query, $user) => $query->where('user_id', '!=', $user->id))
            ->where('location_updated_at', '>=', Carbon::now()->subSeconds(self::LOCATION_FRESHNESS_SECONDS))
            ->whereBetween('current_latitude', [$latitude - $latitudeDelta, $latitude + $latitudeDelta])
            ->whereBetween('current_longitude', [$longitude - $longitudeDelta, $longitude + $longitudeDelta])
            ->whereHas('user', fn ($query) => $query->where('role', 'driver')
                ->whereHas('driverDocuments', fn ($documents) => $documents->submittedLicense()))
            ->limit(50)
            ->get(['current_latitude', 'current_longitude']);

        $nearby = $taxis->map(function (DriverSetting $taxi) use ($latitude, $longitude) {
            $taxiLatitude = (float) $taxi->current_latitude;
            $taxiLongitude = (float) $taxi->current_longitude;
            $latitudeDelta = deg2rad($taxiLatitude - $latitude);
            $longitudeDelta = deg2rad($taxiLongitude - $longitude);
            $haversine = sin($latitudeDelta / 2) ** 2
                + cos(deg2rad($latitude)) * cos(deg2rad($taxiLatitude)) * sin($longitudeDelta / 2) ** 2;
            $distanceKm = 6371 * 2 * atan2(sqrt($haversine), sqrt(1 - $haversine));

            return $distanceKm <= self::SEARCH_RADIUS_KM ? [
                'latitude' => round($taxiLatitude, 3),
                'longitude' => round($taxiLongitude, 3),
            ] : null;
        })->filter()->values();

        return response()->json(['taxis' => $nearby]);
    }

    private function driverSettings(Request $request): DriverSetting
    {
        abort_unless($request->user()->role === 'driver', 403);

        return $request->user()->driverSettings()->firstOrCreate([], ['is_available' => false]);
    }
}