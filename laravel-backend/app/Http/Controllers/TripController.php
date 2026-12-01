<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TripController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $trips = $request->user()->trips()
            ->latest()
            ->limit(20)
            ->get([
                'id',
                'origin_label',
                'destination_label',
                'distance_km',
                'duration_minutes',
                'suggested_fare',
                'status',
                'created_at',
            ]);

        return response()->json(['success' => true, 'trips' => $trips]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'origin_label' => ['required', 'string', 'max:255'],
            'destination_label' => ['required', 'string', 'max:255'],
            'origin_latitude' => ['required', 'numeric', 'between:-90,90'],
            'origin_longitude' => ['required', 'numeric', 'between:-180,180'],
            'destination_latitude' => ['required', 'numeric', 'between:-90,90'],
            'destination_longitude' => ['required', 'numeric', 'between:-180,180'],
            'distance_km' => ['required', 'numeric', 'min:0', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:0', 'max:100000'],
            'suggested_fare' => ['required', 'numeric', 'min:0', 'max:1000000'],
        ]);

        $trip = $request->user()->trips()->create($data + ['status' => 'started']);

        return response()->json(['success' => true, 'trip' => ['id' => $trip->id]], 201);
    }

    public function complete(Request $request, int $trip): JsonResponse
    {
        $record = $request->user()->trips()->findOrFail($trip);
        $record->update(['status' => 'completed']);

        return response()->json(['success' => true]);
    }
}
