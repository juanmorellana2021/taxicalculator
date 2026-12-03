<?php

namespace App\Http\Controllers;

use App\Models\ClientTransfer;
use App\Models\DriverClient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Models\FareRecommendation;
use App\Models\RideRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverClientController extends Controller
{
    // Driver side: the "book of business".
    public function book(Request $request): View
    {
        $driver = $request->user();
        abort_unless($driver->role === 'driver', 403);

        $links = $driver->clientBook()->with('passenger:id,name')->latest('id')->get();
        $linked = $links->whereIn('status', [DriverClient::STATUS_PENDING, DriverClient::STATUS_ACTIVE])->pluck('passenger_id');

        $recentRides = RideRequest::query()
            ->with('passenger:id,name')
            ->where('driver_id', $driver->id)
            ->where('status', 'completed')
            ->whereNotIn('passenger_id', $linked)
            ->latest('completed_at')
            ->limit(30)
            ->get()
            ->unique('passenger_id')
            ->values();

        return view('altoque.book', [
            'active' => $links->where('status', DriverClient::STATUS_ACTIVE)->values(),
            'pending' => $links->where('status', DriverClient::STATUS_PENDING)->values(),
            'recentRides' => $recentRides,
            'incoming' => ClientTransfer::with(['fromDriver:id,name', 'link.passenger:id,name'])->where('to_driver_id', $driver->id)->where('status', 'pending')->get(),
            'outgoing' => ClientTransfer::with(['toDriver:id,name', 'link.passenger:id,name'])->where('from_driver_id', $driver->id)->where('status', 'pending')->get(),
            'referralEarned' => (float) RideRequest::query()->where('referrer_id', $driver->id)->where('status', 'completed')->sum('referral_commission_amount'),
            'referralPercent' => (float) config('altoque_wallet.referral_commission_percent'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $driver = $request->user();
        abort_unless($driver->role === 'driver', 403);
        $data = $request->validate(['ride_request_id' => ['required', 'integer']]);

        $ride = RideRequest::query()
            ->where('id', $data['ride_request_id'])
            ->where('driver_id', $driver->id)
            ->where('status', 'completed')
            ->first();
        if (!$ride) {
            return back()->withErrors(['ride_request_id' => 'Solo puedes agregar pasajeros de viajes que completaste.']);
        }

        $link = DriverClient::firstOrNew(['driver_id' => $driver->id, 'passenger_id' => $ride->passenger_id]);
        if (in_array($link->status, [DriverClient::STATUS_PENDING, DriverClient::STATUS_ACTIVE], true)) {
            return back()->with('status', 'Este pasajero ya está en tu libro o tiene una solicitud pendiente.');
        }
        $link->fill(['status' => DriverClient::STATUS_PENDING, 'ride_request_id' => $ride->id, 'responded_at' => null])->save();

        return back()->with('status', 'Solicitud enviada. El pasajero debe aceptarla para entrar a tu libro.');
    }

    // Offers one client (or the whole book when client_id is empty) to another driver, optionally with a price agreed off-app.
    public function transfer(Request $request): RedirectResponse
    {
        $driver = $request->user();
        abort_unless($driver->role === 'driver', 403);
        $data = $request->validate([
            'email' => ['required', 'email'],
            'client_id' => ['nullable', 'integer'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);

        $target = User::query()->where('email', $data['email'])->where('role', 'driver')->first();
        if (!$target || $target->id === $driver->id) {
            return back()->withErrors(['email' => 'No encontramos a otro conductor con ese correo.']);
        }

        $links = $driver->clientBook()->where('status', DriverClient::STATUS_ACTIVE)
            ->when($data['client_id'] ?? null, fn ($q, $id) => $q->whereKey($id))->get();
        if ($links->isEmpty()) {
            return back()->withErrors(['client_id' => 'No hay clientes activos para transferir.']);
        }

        $count = 0;
        foreach ($links as $link) {
            $exists = ClientTransfer::where('driver_client_id', $link->id)->where('status', ClientTransfer::STATUS_PENDING)->exists();
            if ($exists) {
                continue;
            }
            ClientTransfer::create([
                'driver_client_id' => $link->id,
                'from_driver_id' => $driver->id,
                'to_driver_id' => $target->id,
                // A single price is stored only for single-client offers.
                'price' => ($data['client_id'] ?? null) ? ($data['price'] ?? null) : null,
            ]);
            $count++;
        }

        return back()->with('status', $count ? "Oferta enviada ({$count} cliente(s)). El otro conductor debe aceptarla." : 'Esos clientes ya tienen una oferta pendiente.');
    }

    public function respondTransfer(Request $request, ClientTransfer $transfer, string $decision): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($decision, ['accept', 'decline', 'cancel'], true), 404);
        abort_unless($transfer->to_driver_id === $user->id || $transfer->from_driver_id === $user->id, 404);
        abort_if($decision === 'cancel' ? $transfer->from_driver_id !== $user->id : $transfer->to_driver_id !== $user->id, 404);

        DB::transaction(function () use ($transfer, $decision) {
            $transfer = ClientTransfer::whereKey($transfer->id)->lockForUpdate()->first();
            if ($transfer->status !== ClientTransfer::STATUS_PENDING) {
                return;
            }
            $status = match ($decision) {
                'accept' => ClientTransfer::STATUS_ACCEPTED,
                'decline' => ClientTransfer::STATUS_DECLINED,
                'cancel' => ClientTransfer::STATUS_CANCELLED,
            };
            if ($decision === 'accept') {
                $link = DriverClient::whereKey($transfer->driver_client_id)->lockForUpdate()->first();
                if (!$link || $link->driver_id !== $transfer->from_driver_id || $link->status !== DriverClient::STATUS_ACTIVE) {
                    $status = ClientTransfer::STATUS_CANCELLED;
                } else {
                    $existing = DriverClient::where('driver_id', $transfer->to_driver_id)->where('passenger_id', $link->passenger_id)->first();
                    if ($existing) {
                        $existing->update(['status' => DriverClient::STATUS_ACTIVE, 'responded_at' => now()]);
                        $link->update(['status' => DriverClient::STATUS_REMOVED, 'responded_at' => now()]);
                    } else {
                        $link->update(['driver_id' => $transfer->to_driver_id]);
                    }
                }
            }
            $transfer->update(['status' => $status, 'responded_at' => now()]);
        });

        return back()->with('status', match ($decision) {
            'accept' => 'Transferencia procesada. El pasajero puede salir de tu libro cuando quiera.',
            'decline' => 'Oferta rechazada.',
            'cancel' => 'Oferta cancelada.',
        });
    }

    // Sends a ride on behalf of an active book client to the nearby driver network; this driver earns a commission.
    public function sendRide(Request $request, DriverClient $client): RedirectResponse
    {
        $driver = $request->user();
        abort_unless($driver->role === 'driver' && $client->driver_id === $driver->id, 404);
        if ($client->status !== DriverClient::STATUS_ACTIVE) {
            return back()->withErrors(['ride' => 'Este cliente no está activo en tu libro.']);
        }

        $data = $request->validate([
            'pickup_label' => ['required', 'string', 'max:255'],
            'destination_label' => ['required', 'string', 'max:255'],
            'pickup_latitude' => ['required', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['required', 'numeric', 'between:-180,180'],
            'destination_latitude' => ['required', 'numeric', 'between:-90,90'],
            'destination_longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $hasOpenRide = RideRequest::query()
            ->where('passenger_id', $client->passenger_id)
            ->whereIn('status', ['requested', 'accepted', 'in_progress'])
            ->exists();
        if ($hasOpenRide) {
            return back()->withErrors(['ride' => 'Este cliente ya tiene un viaje activo.']);
        }

        // Straight-line distance with a road factor; the passenger can still negotiate the price.
        $km = round($this->straightLineKm($data) * 1.3, 2);
        $fare = FareRecommendation::current()->quote($km);

        RideRequest::create($data + [
            'passenger_id' => $client->passenger_id,
            'referrer_id' => $driver->id,
            'distance_km' => $km,
            'duration_minutes' => (int) max(1, round($km / 30 * 60)),
            'fare_estimate' => $fare,
            'status' => 'requested',
        ]);

        return back()->with('status', 'Viaje enviado a la red. Ganarás una comisión cuando otro conductor lo complete.');
    }

    private function straightLineKm(array $d): float
    {
        $lat1 = deg2rad((float) $d['pickup_latitude']);
        $lat2 = deg2rad((float) $d['destination_latitude']);
        $dLat = $lat2 - $lat1;
        $dLon = deg2rad((float) $d['destination_longitude'] - (float) $d['pickup_longitude']);
        $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLon / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($a)));
    }

    public function update(Request $request, DriverClient $client): RedirectResponse
    {
        abort_unless($client->driver_id === $request->user()->id, 404);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);
        $client->update(['note' => $data['note'] ?? null]);

        return back()->with('status', 'Nota guardada.');
    }

    public function destroy(Request $request, DriverClient $client): RedirectResponse
    {
        abort_unless($client->driver_id === $request->user()->id, 404);
        $client->update(['status' => DriverClient::STATUS_REMOVED, 'responded_at' => now()]);

        return back()->with('status', 'Cliente quitado de tu libro.');
    }

    // Passenger side: approve or leave a driver's book.
    public function drivers(Request $request): View
    {
        $passenger = $request->user();
        abort_unless($passenger->role === 'passenger', 403);
        $links = $passenger->driverLinks()->with('driver:id,name')->latest('id')->get();

        return view('altoque.my-drivers', [
            'pending' => $links->where('status', DriverClient::STATUS_PENDING)->values(),
            'active' => $links->where('status', DriverClient::STATUS_ACTIVE)->values(),
        ]);
    }

    public function respond(Request $request, DriverClient $client, string $decision): RedirectResponse
    {
        abort_unless($client->passenger_id === $request->user()->id, 404);
        abort_unless(in_array($decision, ['accept', 'decline', 'leave'], true), 404);

        $from = $decision === 'leave' ? DriverClient::STATUS_ACTIVE : DriverClient::STATUS_PENDING;
        if ($client->status !== $from) {
            return back();
        }

        $client->update([
            'status' => match ($decision) {
                'accept' => DriverClient::STATUS_ACTIVE,
                'decline' => DriverClient::STATUS_DECLINED,
                'leave' => DriverClient::STATUS_REMOVED,
            },
            'responded_at' => now(),
        ]);

        return back()->with('status', match ($decision) {
            'accept' => 'Ahora este conductor es de tu confianza.',
            'decline' => 'Solicitud rechazada.',
            'leave' => 'Saliste del libro de este conductor.',
        });
    }
}
