<?php

namespace App\Http\Controllers;

use App\Models\CircuitXpEntry;
use App\Models\CoinEntry;
use App\Models\DriverPayoutAccount;
use App\Models\RideRequest;
use App\Models\User;
use App\Models\UserBadge;
use App\Support\SolanaAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WalletController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->payload($request->user()));
    }

    private function payload(User $user): array
    {
        $isDriver = $user->role === 'driver';

        $xp = (int) CircuitXpEntry::query()->where('user_id', $user->id)->sum('xp');

        $ridesAsPassenger = RideRequest::query()
            ->where('passenger_id', $user->id)
            ->where('status', 'completed')
            ->count();

        $driverTotals = RideRequest::query()
            ->where('driver_id', $user->id)
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as rides, COALESCE(SUM(fare_estimate), 0) as gross, COALESCE(SUM(commission_amount), 0) as commission, COALESCE(SUM(driver_net_amount), 0) as net')
            ->first();

        $referralEarned = $isDriver
            ? (float) RideRequest::query()->where('referrer_id', $user->id)->where('status', 'completed')->sum('referral_commission_amount')
            : 0.0;

        $account = $isDriver
            ? DriverPayoutAccount::query()->where('user_id', $user->id)->first()
            : null;

        return [
            'xp' => $xp,
            'coins' => (int) CoinEntry::query()->where('user_id', $user->id)->sum('amount'),
            'badges' => UserBadge::query()->where('user_id', $user->id)->pluck('badge_key')->values()->all(),
            'wallet_address' => $user->wallet_address,
            'xp_per_passenger_ride' => CircuitXpEntry::RIDE_COMPLETION_XP,
            'xp_per_driver_ride' => CircuitXpEntry::DRIVER_RIDE_COMPLETION_XP,
            'rides_as_passenger' => $ridesAsPassenger,
            'is_driver' => $isDriver,
            'commission_percent' => (float) config('altoque_wallet.commission_percent'),
            'commission_free_until' => $isDriver ? $user->commissionFreeUntil()?->toIso8601String() : null,
            'earnings' => $isDriver ? [
                'rides' => (int) $driverTotals->rides,
                'gross' => round((float) $driverTotals->gross, 2),
                'commission' => round((float) $driverTotals->commission, 2),
                'net' => round((float) $driverTotals->net, 2),
                'referral' => round($referralEarned, 2),
            ] : null,
            'payout_account' => $account ? [
                'holder_name' => $account->holder_name,
                'bank_name' => $account->bank_name,
                'account_number' => DriverPayoutAccount::mask($account->account_number),
                'cci' => DriverPayoutAccount::mask($account->cci),
                'yape_phone' => DriverPayoutAccount::mask($account->yape_phone),
                'plin_phone' => DriverPayoutAccount::mask($account->plin_phone),
            ] : null,
        ];
    }

    public function saveWalletAddress(Request $request): JsonResponse
    {
        $data = $request->validate([
            'wallet_address' => ['required', 'string', 'max:44', function (string $attribute, mixed $value, \Closure $fail) {
                if (! SolanaAddress::isValid($value)) {
                    $fail('Ingresa una dirección de billetera Solana válida.');
                }
            }],
        ]);

        $user = $request->user();
        $user->forceFill(['wallet_address' => $data['wallet_address']])->save();

        return response()->json(['success' => true] + $this->payload($user));
    }

    public function removeWalletAddress(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill(['wallet_address' => null])->save();

        return response()->json(['success' => true] + $this->payload($user));
    }

    public function savePayoutAccount(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'driver', 403, 'Solo conductores pueden guardar datos de cobro.');

        $data = $request->validate([
            'holder_name' => ['required', 'string', 'max:120'],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'account_number' => ['nullable', 'digits_between:8,20'],
            'cci' => ['nullable', 'digits:20'],
            'yape_phone' => ['nullable', 'digits:9'],
            'plin_phone' => ['nullable', 'digits:9'],
        ]);

        $account = DriverPayoutAccount::query()->firstOrNew(['user_id' => $request->user()->id]);
        $account->holder_name = $data['holder_name'];
        $account->bank_name = $data['bank_name'] ?? null;

        // Blank sensitive fields keep the stored value, so the driver can update one field at a time.
        foreach (['account_number', 'cci', 'yape_phone', 'plin_phone'] as $key) {
            if (filled($data[$key] ?? null)) {
                $account->{$key} = $data[$key];
            }
        }

        if (! filled($account->account_number) && ! filled($account->cci) && ! filled($account->yape_phone) && ! filled($account->plin_phone)) {
            throw ValidationException::withMessages([
                'account_number' => 'Ingresa una cuenta bancaria, CCI, Yape o Plin.',
            ]);
        }

        $account->save();

        return response()->json(['success' => true] + $this->payload($request->user()));
    }
}
