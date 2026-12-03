<?php

namespace App\Http\Controllers;

use App\Models\RideMessage;
use App\Models\FareRecommendation;
use App\Models\RideRequest;
use App\Models\CircuitXpEntry;
use App\Services\CircuitRewards;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RideRequestController extends Controller
{
    private const OPEN_STATUSES = ['requested', 'accepted', 'in_progress'];
    private const NEARBY_RADIUS_KM = 15;
    private const LOCATION_FRESHNESS_SECONDS = 45;

    public function active(Request $request): JsonResponse
    {
        $user = $request->user();
        $ride = $this->activeRideFor($user);

        return response()->json(['ride' => $ride ? $this->serializeRide($ride, $user->id) : null]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'passenger', 403);
        abort_if($this->activeRideFor($request->user()) !== null, 409, 'Ya tienes un viaje activo.');

        $data = $request->validate([
            'pickup_label' => ['required', 'string', 'max:255'],
            'destination_label' => ['required', 'string', 'max:255'],
            'pickup_latitude' => ['required', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['required', 'numeric', 'between:-180,180'],
            'destination_latitude' => ['required', 'numeric', 'between:-90,90'],
            'destination_longitude' => ['required', 'numeric', 'between:-180,180'],
            'distance_km' => ['required', 'numeric', 'min:0', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:0', 'max:100000'],
            'fare_estimate' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'fare_version' => ['sometimes', 'integer', 'min:1'],
            'is_circuit_ride' => ['sometimes', 'boolean'],
            'circuit_level' => ['nullable', 'integer', 'min:1', 'max:4'],
        ]);

        $isCircuitRide = (bool) ($data['is_circuit_ride'] ?? false);
        $circuitLevel = $isCircuitRide ? (int) ($data['circuit_level'] ?? 0) : null;
        $profile = $request->user()->circuitProfile;
        $circuitStops = null;

        if ($isCircuitRide) {
            abort_unless($profile?->is_enabled && $profile->selected_board === 'taxi_hunt', 403, 'Activa Taxi Hunt antes de solicitar un Circuit Ride.');

            $levelStopCounts = config('circuit.boards.taxi_hunt.levels', []);
            $stopCount = $levelStopCounts[$circuitLevel] ?? null;
            $xp = (int) CircuitXpEntry::query()
                ->where('user_id', $request->user()->id)
                ->where('board', 'taxi_hunt')
                ->sum('xp');
            $playerLevel = CircuitXpEntry::levelForXp($xp);

            if (!$stopCount || $circuitLevel > $playerLevel) {
                return response()->json(['success' => false, 'message' => 'Ese nivel de circuito todavía está bloqueado.'], 422);
            }

            $circuitStops = array_slice(config('circuit.boards.taxi_hunt.stops', []), 0, $stopCount);
            $circuitStops = array_map(fn (array $stop) => $stop + ['checked_in_at' => null], $circuitStops);

            $data['destination_label'] = $data['pickup_label'];
            $data['destination_latitude'] = $data['pickup_latitude'];
            $data['destination_longitude'] = $data['pickup_longitude'];
        }

        $passengerBoard = $profile?->is_enabled ? $profile->selected_board : null;
        unset($data['is_circuit_ride'], $data['circuit_level']);
        return DB::transaction(function () use ($request, $data, $passengerBoard, $isCircuitRide, $circuitLevel, $circuitStops): JsonResponse {
            $recommendation = FareRecommendation::query()->lockForUpdate()->findOrFail(1);
            $quote = $recommendation->quote((float) $data['distance_km']);
            if ((isset($data['fare_version']) && $recommendation->version !== (int) $data['fare_version'])
                || abs((float) $data['fare_estimate'] - $quote) > 0.001) {
                return response()->json(['success' => false, 'message' => 'La tarifa recomendada cambió. Recarga la página y calcula la ruta de nuevo.'], 409);
            }
            unset($data['fare_version']);
            $data['fare_estimate'] = $quote;
            $ride = $request->user()->passengerRideRequests()->create($data + [
                'status' => 'requested',
                'passenger_circuit_board' => $passengerBoard,
                'is_circuit_ride' => $isCircuitRide,
                'circuit_level' => $circuitLevel,
                'circuit_stops' => $circuitStops,
            ]);

            return response()->json(['success' => true, 'ride' => $this->serializeRide($ride, $request->user()->id)], 201);
        });
    }

    public function nearby(Request $request): JsonResponse
    {
        $driver = $request->user();
        abort_unless($driver->role === 'driver', 403);

        $settings = $driver->driverSettings()->first();
        if (!$settings?->is_available
            || !$settings->hasVehicleDetails()
            || !$driver->hasSubmittedLicense()
            || !$settings->current_latitude
            || !$settings->current_longitude
            || !$settings->location_updated_at
            || $settings->location_updated_at->lt(Carbon::now()->subSeconds(self::LOCATION_FRESHNESS_SECONDS))) {
            return response()->json(['rides' => []]);
        }

        $driverLatitude = (float) $settings->current_latitude;
        $driverLongitude = (float) $settings->current_longitude;
        $latitudeDelta = self::NEARBY_RADIUS_KM / 111;
        $longitudeDelta = min(180, self::NEARBY_RADIUS_KM / max(0.01, 111 * cos(deg2rad($driverLatitude))));

        $rides = RideRequest::query()
            ->where('status', 'requested')
            ->where(fn ($query) => $query->whereNull('referrer_id')->orWhere('referrer_id', '!=', $driver->id))
            ->whereBetween('pickup_latitude', [$driverLatitude - $latitudeDelta, $driverLatitude + $latitudeDelta])
            ->whereBetween('pickup_longitude', [$driverLongitude - $longitudeDelta, $driverLongitude + $longitudeDelta])
            ->latest()
            ->limit(10)
            ->get()
            ->filter(fn (RideRequest $ride) => $this->distanceKm($driverLatitude, $driverLongitude, (float) $ride->pickup_latitude, (float) $ride->pickup_longitude) <= self::NEARBY_RADIUS_KM)
            ->map(fn (RideRequest $ride) => [
                'id' => $ride->id,
                'pickup_label' => $ride->pickup_label,
                'destination_label' => $ride->destination_label,
                'distance_km' => $ride->distance_km,
                'duration_minutes' => $ride->duration_minutes,
                'fare_estimate' => $ride->fare_estimate,
                'passenger_offer' => $this->livePassengerOfferAmount($ride),
                'is_circuit_ride' => $ride->is_circuit_ride,
                'circuit_level' => $ride->circuit_level,
                'circuit_stops' => $ride->circuit_stops,
                'created_at' => $ride->created_at,
            ])
            ->values();

        return response()->json(['rides' => $rides]);
    }

    public function accept(Request $request, int $ride): JsonResponse
    {
        $driver = $request->user();
        abort_unless($driver->role === 'driver', 403);
        abort_if(RideRequest::query()->whereKey($ride)->where('referrer_id', $driver->id)->exists(), 403, 'Este viaje es para otros conductores de la red.');
        $settings = $driver->driverSettings()->firstOrFail();
        abort_unless($settings->hasVehicleDetails(), 409, 'Completa los datos de tu vehículo antes de aceptar viajes.');
        abort_unless($settings->is_available, 409, 'Activa tu disponibilidad para aceptar viajes.');
        abort_if($this->activeRideFor($driver) !== null, 409, 'Ya tienes un viaje activo.');

        $accepted = DB::transaction(function () use ($ride, $driver): ?RideRequest {
            $record = RideRequest::query()->whereKey($ride)->lockForUpdate()->first();
            if (!$record || $record->status !== 'requested') {
                return null;
            }
            abort_if($record->referrer_id === $driver->id, 403, 'Este viaje es para otros conductores de la red.');

            abort_unless($driver->hasSubmittedLicense(true), 409, 'Sube tu licencia de conducir antes de aceptar viajes.');

            $driverBoard = $driver->circuitProfile()->where('is_enabled', true)->value('selected_board');

            // If the passenger has a live price offer, the driver accepts that price.
            $passengerOffer = $record->offers()
                ->where('sender_role', 'passenger')
                ->where('status', 'pending')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->first();

            $record->update([
                'driver_id' => $driver->id,
                'driver_circuit_board' => $driverBoard,
                'status' => 'accepted',
                'accepted_at' => now(),
                'fare_estimate' => $passengerOffer?->amount ?? $record->fare_estimate,
            ]);

            $record->offers()->where('status', 'pending')->update(['status' => 'closed']);
            $passengerOffer?->update(['status' => 'accepted']);

            return $record->fresh(['passenger', 'driver.driverSettings']);
        });

        if (!$accepted) {
            return response()->json(['success' => false, 'message' => 'Este viaje ya no está disponible.'], 409);
        }

        return response()->json(['success' => true, 'ride' => $this->serializeRide($accepted, $driver->id)]);
    }

    public function start(Request $request, int $ride): JsonResponse
    {
        return $this->transition($request, $ride, 'accepted', 'in_progress', 'started_at', true);
    }

    public function complete(Request $request, int $ride): JsonResponse
    {
        return $this->transition($request, $ride, 'in_progress', 'completed', 'completed_at', true);
    }

    public function checkInCircuitStop(Request $request, int $ride, string $stop): JsonResponse
    {
        $driver = $request->user();
        abort_unless($driver->role === 'driver', 403);

        return DB::transaction(function () use ($request, $driver, $ride, $stop): JsonResponse {
            $record = RideRequest::query()
                ->whereKey($ride)
                ->where('driver_id', $driver->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($record->is_circuit_ride && $record->status === 'in_progress', 409, 'El check-in solo está disponible durante un Circuit Ride activo.');

            $stops = $record->circuit_stops ?? [];
            $nextIndex = (int) $record->circuit_stops_completed;
            $nextStop = $stops[$nextIndex] ?? null;
            abort_unless($nextStop && $nextStop['key'] === $stop, 409, 'Completa las paradas en el orden indicado.');

            $settings = $driver->driverSettings()->first();
            if (!$settings?->location_updated_at
                || $settings->location_updated_at->lt(Carbon::now()->subSeconds(self::LOCATION_FRESHNESS_SECONDS))) {
                return response()->json(['success' => false, 'message' => 'Esperando una ubicación GPS reciente del conductor.'], 409);
            }

            $distanceMeters = $this->distanceKm(
                (float) $settings->current_latitude,
                (float) $settings->current_longitude,
                (float) $nextStop['latitude'],
                (float) $nextStop['longitude']
            ) * 1000;
            if ($distanceMeters > (int) $nextStop['geofence_radius_m']) {
                return response()->json(['success' => false, 'message' => 'Acércate a la parada para registrar el check-in.'], 422);
            }

            $nextStop['checked_in_at'] = now()->toIso8601String();
            $stops[$nextIndex] = $nextStop;
            $record->update([
                'circuit_stops' => $stops,
                'circuit_stops_completed' => $nextIndex + 1,
            ]);

            $stopXp = (int) config('circuit.ride_xp_per_stop', 10) * CircuitXpEntry::xpMultiplierForLevel((int) $record->circuit_level);
            $earnedXp = 0;
            foreach ([
                [$record->passenger_id, $record->passenger_circuit_board],
                [$record->driver_id, $record->driver_circuit_board],
            ] as [$participantId, $board]) {
                if (!$participantId || !$board) {
                    continue;
                }

                $entry = CircuitXpEntry::query()->firstOrCreate(
                    ['user_id' => $participantId, 'ride_request_id' => $record->id, 'reward_key' => 'stop:'.$stop],
                    ['board' => $board, 'xp' => $stopXp]
                );
                if ($entry->wasRecentlyCreated && $participantId === $driver->id) {
                    $earnedXp += $entry->xp;
                }
            }

            $rideResponse = $this->serializeRide($record->fresh(['passenger', 'driver.driverSettings']), $driver->id);

            return response()->json([
                'success' => true,
                'ride' => $rideResponse,
                'stop' => $nextStop,
                'circuit_xp_earned' => $earnedXp,
            ]);
        });
    }

    public function cancel(Request $request, int $ride): JsonResponse
    {
        $user = $request->user();
        $result = DB::transaction(function () use ($ride, $user): ?RideRequest {
            $record = RideRequest::query()->whereKey($ride)->lockForUpdate()->first();
            if (!$record || !in_array($record->status, ['requested', 'accepted'], true)) {
                return null;
            }
            $isParticipant = $record->passenger_id === $user->id || $record->driver_id === $user->id;
            if (!$isParticipant) {
                return null;
            }

            $record->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            return $record->fresh(['passenger', 'driver.driverSettings']);
        });

        if (!$result) {
            return response()->json(['success' => false, 'message' => 'No se puede cancelar este viaje.'], 409);
        }

        return response()->json(['success' => true, 'ride' => $this->serializeRide($result, $user->id)]);
    }

    public function messages(Request $request, int $ride): JsonResponse
    {
        $record = $this->participantRide($request, $ride);
        $messages = $record->messages()->with('sender:id,name')->latest('id')->limit(50)->get()->reverse()->values();

        return response()->json(['messages' => $messages->map(fn (RideMessage $message) => [
            'id' => $message->id,
            'body' => $message->body,
            'sender_id' => $message->sender_id,
            'sender_name' => $message->sender->name,
            'created_at' => $message->created_at,
        ])]);
    }

    public function sendMessage(Request $request, int $ride): JsonResponse
    {
        $record = $this->participantRide($request, $ride);
        abort_unless(in_array($record->status, ['accepted', 'in_progress'], true), 409, 'El chat está disponible durante un viaje activo.');
        $data = $request->validate(['body' => ['required', 'string', 'min:1', 'max:1000']]);

        $message = $record->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => trim($data['body']),
        ]);

        return response()->json(['success' => true, 'message' => [
            'id' => $message->id,
            'body' => $message->body,
            'sender_id' => $message->sender_id,
            'sender_name' => $request->user()->name,
            'created_at' => $message->created_at,
        ]], 201);
    }

    private function transition(Request $request, int $ride, string $from, string $to, string $timestamp, bool $driverOnly): JsonResponse
    {
        $user = $request->user();
        abort_if($driverOnly && $user->role !== 'driver', 403);

        $earnedXp = 0;
        $failureMessage = 'No se puede cambiar este viaje.';
        $result = DB::transaction(function () use ($ride, $user, $from, $to, $timestamp, &$earnedXp, &$failureMessage): ?RideRequest {
            $record = RideRequest::query()->whereKey($ride)->where('driver_id', $user->id)->lockForUpdate()->first();
            if (!$record || $record->status !== $from) {
                return null;
            }
            if ($to === 'completed'
                && $record->is_circuit_ride
                && $record->circuit_stops_completed < count($record->circuit_stops ?? [])) {
                $failureMessage = 'Completa todas las paradas del circuito antes de finalizar.';

                return null;
            }
            $updates = ['status' => $to, $timestamp => now()];
            if ($to === 'completed') {
                $fare = round((float) $record->fare_estimate, 2);
                $commissionPercent = $user->commissionFreeUntil() ? 0.0 : (float) config('altoque_wallet.commission_percent');
                $commission = round($fare * $commissionPercent / 100, 2);
                $referral = $record->referrer_id && $record->referrer_id !== $record->driver_id
                    ? round($fare * (float) config('altoque_wallet.referral_commission_percent') / 100, 2)
                    : 0.0;
                $updates += [
                    'commission_amount' => $commission,
                    'referral_commission_amount' => $referral,
                    'driver_net_amount' => round($fare - $commission - $referral, 2),
                ];
            }
            $record->update($updates);

            if ($to === 'completed') {
                foreach ([
                    [$record->passenger_id, $record->passenger_circuit_board, CircuitXpEntry::RIDE_COMPLETION_XP],
                    [$record->driver_id, $record->driver_circuit_board, CircuitXpEntry::DRIVER_RIDE_COMPLETION_XP],
                ] as [$participantId, $board, $xp]) {
                    if (!$participantId) {
                        continue;
                    }

                    $entry = CircuitXpEntry::query()->firstOrCreate(
                        ['user_id' => $participantId, 'ride_request_id' => $record->id, 'reward_key' => 'ride'],
                        ['board' => $board ?: CircuitXpEntry::DEFAULT_BOARD, 'xp' => $xp]
                    );

                    if ($entry->wasRecentlyCreated && $participantId === $user->id) {
                        $earnedXp += $entry->xp;
                    }
                }

                if ($record->is_circuit_ride) {
                    CircuitRewards::awardForCompletedRide($record);
                }
            }

            return $record->fresh(['passenger', 'driver.driverSettings']);
        });

        if (!$result) {
            return response()->json(['success' => false, 'message' => $failureMessage], 409);
        }

        $response = ['success' => true, 'ride' => $this->serializeRide($result, $user->id)];
        if ($to === 'completed') {
            $response['circuit_xp_earned'] = $earnedXp;
        }

        return response()->json($response);
    }

    private function participantRide(Request $request, int $ride): RideRequest
    {
        return RideRequest::query()
            ->whereKey($ride)
            ->where(fn ($query) => $query->where('passenger_id', $request->user()->id)->orWhere('driver_id', $request->user()->id))
            ->firstOrFail();
    }

    private function activeRideFor($user): ?RideRequest
    {
        $column = $user->role === 'driver' ? 'driver_id' : 'passenger_id';

        return RideRequest::query()
            ->where($column, $user->id)
            ->whereIn('status', self::OPEN_STATUSES)
            ->with(['passenger', 'driver.driverSettings'])
            ->latest('id')
            ->first();
    }

    private function serializeRide(RideRequest $ride, int $viewerId): array
    {
        $ride->loadMissing(['passenger', 'driver.driverSettings']);
        $assigned = in_array($ride->status, ['accepted', 'in_progress'], true);
        $driverSettings = $ride->driver?->driverSettings;
        $fresh = $driverSettings?->location_updated_at?->gte(Carbon::now()->subSeconds(self::LOCATION_FRESHNESS_SECONDS));

        return [
            'id' => $ride->id,
            'status' => $ride->status,
            'pickup_label' => $ride->pickup_label,
            'destination_label' => $ride->destination_label,
            'pickup_latitude' => (float) $ride->pickup_latitude,
            'pickup_longitude' => (float) $ride->pickup_longitude,
            'destination_latitude' => (float) $ride->destination_latitude,
            'destination_longitude' => (float) $ride->destination_longitude,
            'distance_km' => $ride->distance_km,
            'duration_minutes' => $ride->duration_minutes,
            'fare_estimate' => $ride->fare_estimate,
            'is_circuit_ride' => (bool) $ride->is_circuit_ride,
            'circuit_level' => $ride->circuit_level,
            'circuit_stops' => $ride->circuit_stops ?? [],
            'circuit_stops_completed' => (int) $ride->circuit_stops_completed,
            'passenger' => $assigned || $ride->passenger_id === $viewerId ? ['id' => $ride->passenger->id, 'name' => $ride->passenger->name] : null,
            'driver' => $assigned && $ride->driver ? [
                'id' => $ride->driver->id,
                'name' => $ride->driver->name,
                'vehicle' => $viewerId === $ride->passenger_id ? $driverSettings?->vehicleDetails() : null,
            ] : null,
            'driver_location' => $assigned && $fresh ? [
                'latitude' => (float) $driverSettings->current_latitude,
                'longitude' => (float) $driverSettings->current_longitude,
                'updated_at' => $driverSettings->location_updated_at,
            ] : null,
            'can_chat' => $assigned,
        ];
    }

    private function livePassengerOfferAmount(RideRequest $ride): ?float
    {
        $amount = $ride->offers()
            ->where('sender_role', 'passenger')
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->value('amount');

        return $amount === null ? null : (float) $amount;
    }

    private function distanceKm(float $firstLatitude, float $firstLongitude, float $secondLatitude, float $secondLongitude): float
    {
        $latitudeDelta = deg2rad($secondLatitude - $firstLatitude);
        $longitudeDelta = deg2rad($secondLongitude - $firstLongitude);
        $haversine = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($firstLatitude)) * cos(deg2rad($secondLatitude)) * sin($longitudeDelta / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($haversine), sqrt(1 - $haversine));
    }
}
