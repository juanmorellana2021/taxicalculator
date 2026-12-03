<?php

namespace App\Http\Controllers;

use App\Models\RideOffer;
use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RideOfferController extends Controller
{
    private const OPEN_STATUSES = ['requested', 'accepted', 'in_progress'];
    private const NEARBY_RADIUS_KM = 15;
    private const LOCATION_FRESHNESS_SECONDS = 45;

    public function index(Request $request, int $ride): JsonResponse
    {
        $user = $request->user();
        $record = $this->viewableRide($user, $ride);
        $this->expireStaleOffers($record);

        $driverOffers = $record->offers()
            ->where('sender_role', 'driver')
            ->where('status', 'pending')
            ->oldest('id')
            ->get();
        $passengerOffer = $this->pendingPassengerOffer($record);

        $payload = [
            'suggested_fare' => (float) $record->fare_estimate,
            'min_amount' => $this->minAmount($record),
            'max_amount' => $this->maxAmount($record),
            'expires_minutes' => (int) config('altoque_offers.expires_minutes'),
            'passenger_offer' => $passengerOffer ? $this->serializeOffer($passengerOffer) : null,
        ];

        if ($user->role === 'passenger') {
            $visible = (int) config('altoque_offers.visible_driver_offers');
            $payload['driver_offers'] = $driverOffers
                ->take($visible)
                ->map(fn (RideOffer $offer) => $this->serializeOffer($offer))
                ->values();
            $payload['queued_count'] = max(0, $driverOffers->count() - $visible);
            $payload['rounds_left'] = max(0, $this->maxRounds() - $record->offers()->where('sender_role', 'passenger')->count());
        } else {
            $own = $driverOffers->firstWhere('user_id', $user->id);
            $payload['my_offer'] = $own ? $this->serializeOffer($own) : null;
            $payload['rounds_left'] = max(0, $this->maxRounds() - $record->offers()
                ->where('sender_role', 'driver')
                ->where('user_id', $user->id)
                ->count());
        }

        return response()->json($payload);
    }

    public function storePassengerOffer(Request $request, int $ride): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'passenger', 403);
        $amount = $this->validatedAmount($request);

        $offer = DB::transaction(function () use ($user, $ride, $amount): RideOffer {
            $record = RideRequest::query()
                ->whereKey($ride)
                ->where('passenger_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($record->status === 'requested', 409, 'Este viaje ya tiene conductor.');
            $this->expireStaleOffers($record);
            abort_if($amount <= 0, 422, 'Ingresa un precio mayor a cero.');
            abort_if(
                $record->offers()->where('sender_role', 'passenger')->count() >= $this->maxRounds(),
                409,
                'Ya usaste tus ofertas en este viaje.'
            );

            // Only one passenger price is active at a time.
            $record->offers()
                ->where('sender_role', 'passenger')
                ->where('status', 'pending')
                ->update(['status' => 'withdrawn']);

            return $record->offers()->create([
                'user_id' => $user->id,
                'sender_role' => 'passenger',
                'amount' => $amount,
                'status' => 'pending',
                'expires_at' => now()->addMinutes((int) config('altoque_offers.expires_minutes')),
            ]);
        });

        return response()->json(['success' => true, 'offer' => $this->serializeOffer($offer)], 201);
    }

    public function storeDriverOffer(Request $request, int $ride): JsonResponse
    {
        $driver = $request->user();
        abort_unless($driver->role === 'driver', 403);
        $amount = $this->validatedAmount($request);

        $offer = DB::transaction(function () use ($driver, $ride, $amount): RideOffer {
            $record = RideRequest::query()->whereKey($ride)->lockForUpdate()->firstOrFail();
            abort_unless($record->status === 'requested', 409, 'Este viaje ya no está disponible.');
            $this->expireStaleOffers($record);

            $blocker = $this->offerBlocker($driver, $record);
            abort_if($blocker !== null, 409, $blocker);
            $this->assertWithinRange($record, $amount);

            abort_if(
                $record->offers()->where('sender_role', 'driver')->where('user_id', $driver->id)->count() >= $this->maxRounds(),
                409,
                'Ya usaste tus ofertas en este viaje.'
            );
            abort_if(
                $record->offers()
                    ->where('sender_role', 'driver')
                    ->where('status', 'pending')
                    ->where('user_id', '!=', $driver->id)
                    ->count() >= (int) config('altoque_offers.queue_limit'),
                409,
                'Este viaje ya tiene muchas ofertas. Intenta más tarde.'
            );

            // One active offer per driver: a new offer replaces the pending one.
            $record->offers()
                ->where('sender_role', 'driver')
                ->where('user_id', $driver->id)
                ->where('status', 'pending')
                ->update(['status' => 'withdrawn']);

            return $record->offers()->create([
                'user_id' => $driver->id,
                'sender_role' => 'driver',
                'amount' => $amount,
                'status' => 'pending',
                'expires_at' => now()->addMinutes((int) config('altoque_offers.expires_minutes')),
            ]);
        });

        return response()->json(['success' => true, 'offer' => $this->serializeOffer($offer)], 201);
    }

    public function acceptDriverOffer(Request $request, int $ride, int $offer): JsonResponse
    {
        $passenger = $request->user();
        abort_unless($passenger->role === 'passenger', 403);

        $record = DB::transaction(function () use ($passenger, $ride, $offer): RideRequest {
            $record = RideRequest::query()
                ->whereKey($ride)
                ->where('passenger_id', $passenger->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($record->status === 'requested', 409, 'Este viaje ya tiene conductor.');
            $this->expireStaleOffers($record);

            $visibleIds = $record->offers()
                ->where('sender_role', 'driver')
                ->where('status', 'pending')
                ->oldest('id')
                ->limit((int) config('altoque_offers.visible_driver_offers'))
                ->pluck('id');
            abort_unless($visibleIds->contains($offer), 409, 'Esta oferta ya no está disponible.');

            $selected = $record->offers()->whereKey($offer)->firstOrFail();
            $driver = User::query()->with('driverSettings')->findOrFail($selected->user_id);
            $blocker = $this->acceptBlocker($driver);
            abort_if($blocker !== null, 409, $blocker);

            $this->assignDriver($record, $driver, $selected->amount, $selected);

            return $record->fresh(['passenger', 'driver.driverSettings']);
        });

        return response()->json(['success' => true, 'ride' => [
            'id' => $record->id,
            'status' => $record->status,
            'driver_id' => $record->driver_id,
            'fare_estimate' => (float) $record->fare_estimate,
        ]]);
    }

    public function withdraw(Request $request, int $ride, int $offer): JsonResponse
    {
        $updated = RideOffer::query()
            ->whereKey($offer)
            ->where('ride_request_id', $ride)
            ->where('user_id', $request->user()->id)
            ->where('status', 'pending')
            ->update(['status' => 'withdrawn']);

        abort_unless($updated > 0, 409, 'No se puede retirar esta oferta.');

        return response()->json(['success' => true]);
    }

    private function assignDriver(RideRequest $record, User $driver, $fare, ?RideOffer $acceptedOffer): void
    {
        $driverBoard = $driver->circuitProfile()->where('is_enabled', true)->value('selected_board');

        $record->update([
            'driver_id' => $driver->id,
            'driver_circuit_board' => $driverBoard,
            'status' => 'accepted',
            'accepted_at' => now(),
            'fare_estimate' => $fare,
        ]);

        $record->offers()->where('status', 'pending')->update(['status' => 'closed']);
        $acceptedOffer?->update(['status' => 'accepted']);
    }

    private function viewableRide($user, int $ride): RideRequest
    {
        $query = RideRequest::query()->whereKey($ride);

        if ($user->role === 'passenger') {
            $query->where('passenger_id', $user->id);
        } else {
            $query->where(fn ($q) => $q->where('driver_id', $user->id)->orWhere('status', 'requested'));
        }

        return $query->firstOrFail();
    }

    private function pendingPassengerOffer(RideRequest $record): ?RideOffer
    {
        return $record->offers()
            ->where('sender_role', 'passenger')
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();
    }

    private function expireStaleOffers(RideRequest $record): void
    {
        $record->offers()
            ->where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);
    }

    private function validatedAmount(Request $request): float
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0', 'max:1000000']]);

        return round((float) $data['amount'], 2);
    }

    private function minAmount(RideRequest $record): float
    {
        return round((float) $record->fare_estimate * (int) config('altoque_offers.min_percent') / 100, 2);
    }

    private function maxAmount(RideRequest $record): float
    {
        return round((float) $record->fare_estimate * (int) config('altoque_offers.max_percent') / 100, 2);
    }

    private function assertWithinRange(RideRequest $record, float $amount): void
    {
        abort_if(
            $amount < $this->minAmount($record) || $amount > $this->maxAmount($record),
            422,
            'El precio está fuera del rango permitido.'
        );
    }

    private function maxRounds(): int
    {
        return (int) config('altoque_offers.max_rounds_per_side');
    }

    private function offerBlocker(User $driver, RideRequest $record): ?string
    {
        $settings = $driver->driverSettings()->first();

        if ($record->referrer_id === $driver->id) {
            return 'Este viaje es para otros conductores de la red.';
        }

        if (!$settings?->is_available) {
            return 'Activa tu disponibilidad para ofertar.';
        }

        if (!$settings->current_latitude
            || !$settings->current_longitude
            || !$settings->location_updated_at
            || $settings->location_updated_at->lt(Carbon::now()->subSeconds(self::LOCATION_FRESHNESS_SECONDS))) {
            return 'Esperando una ubicación GPS reciente.';
        }

        $distance = $this->distanceKm(
            (float) $settings->current_latitude,
            (float) $settings->current_longitude,
            (float) $record->pickup_latitude,
            (float) $record->pickup_longitude
        );
        if ($distance > self::NEARBY_RADIUS_KM) {
            return 'Este viaje está fuera de tu zona.';
        }

        return $this->acceptBlocker($driver);
    }

    private function acceptBlocker(User $driver): ?string
    {
        $settings = $driver->driverSettings()->first();
        if (!$settings?->hasVehicleDetails()) {
            return 'El conductor debe completar los datos de su vehículo.';
        }
        if (!$driver->hasSubmittedLicense(true)) {
            return 'El conductor debe subir su licencia de conducir.';
        }
        if (!$settings?->is_available) {
            return 'El conductor ya no está disponible.';
        }

        $busy = RideRequest::query()
            ->where('driver_id', $driver->id)
            ->whereIn('status', self::OPEN_STATUSES)
            ->exists();

        return $busy ? 'El conductor ya tiene un viaje activo.' : null;
    }

    private function distanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * 6371 * asin(min(1, sqrt($a)));
    }

    private function serializeOffer(RideOffer $offer): array
    {
        $offer->loadMissing('user:id,name');

        return [
            'id' => $offer->id,
            'sender_role' => $offer->sender_role,
            'sender_name' => $offer->user->name,
            'amount' => (float) $offer->amount,
            'status' => $offer->status,
            'expires_at' => $offer->expires_at->toIso8601String(),
        ];
    }
}
