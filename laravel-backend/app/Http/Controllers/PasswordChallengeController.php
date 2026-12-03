<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VerificationChallenge;
use App\Services\VerificationCodeDeliveryService;
use App\Support\AccountRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordChallengeController extends Controller
{
    public function start(Request $request, User $user, bool $admin = false): bool
    {
        $key = 'verification-send:'.hash('sha256', 'email|'.$user->email);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return false;
        }
        RateLimiter::hit($key, 60);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        try {
            $sent = app(VerificationCodeDeliveryService::class)->send($user->email, $code);
        } catch (TransportExceptionInterface $exception) {
            Log::error('Verification email delivery failed.', ['exception' => $exception]);
            return false;
        }
        if (!$sent) {
            Log::error('Verification email delivery is unavailable.');
            return false;
        }

        $challenge = VerificationChallenge::create([
            'user_id' => $user->id,
            'channel' => 'email',
            'destination' => $user->email,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'max_attempts' => 5,
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now(),
        ]);

        $request->session()->regenerate();
        $request->session()->put('password_challenge', [
            'id' => $challenge->id,
            'user_id' => $user->id,
            'password_hash' => hash('sha256', (string) $user->password),
            'role' => AccountRole::forRequest($request),
            'admin' => $admin,
        ]);

        return true;
    }

    public function show(Request $request): View|RedirectResponse
    {
        if (!$request->session()->has('password_challenge')) {
            return redirect()->route('login');
        }

        return view('auth.code');
    }

    public function verify(Request $request): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'regex:/^\d{6}$/']]);
        $pending = $request->session()->get('password_challenge');
        if (!is_array($pending)) {
            return redirect()->route('login')->withErrors(['email' => 'Inicia sesión nuevamente.']);
        }

        $user = DB::transaction(function () use ($pending, $validated): ?User {
            $challenge = VerificationChallenge::query()
                ->whereKey($pending['id'])
                ->where('user_id', $pending['user_id'])
                ->lockForUpdate()
                ->first();
            $user = User::find($pending['user_id']);
            if (!$challenge || !$user || $challenge->consumed_at || $challenge->expires_at->isPast()
                || $challenge->attempts >= $challenge->max_attempts
                || !hash_equals($pending['password_hash'], hash('sha256', (string) $user->password))
                || $challenge->destination !== $user->email
                || ($pending['admin'] && !$user->is_admin)) {
                return null;
            }

            if (!Hash::check($validated['code'], $challenge->code_hash)) {
                $challenge->increment('attempts');
                if ($challenge->attempts >= $challenge->max_attempts) {
                    $challenge->update(['consumed_at' => now()]);
                }

                return null;
            }

            $challenge->update(['consumed_at' => now()]);
            if (!$user->hasVerifiedEmail()) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            return $user;
        });

        if (!$user) {
            return back()->withErrors(['code' => 'El código es inválido o ha expirado. Inicia sesión nuevamente si agotaste tus intentos.']);
        }

        $request->session()->forget('password_challenge');
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        if ($pending['admin']) {
            return redirect()->route('admin.dashboard');
        }

        AccountRole::assign($user, $pending['role']);

        if ($user->role === 'driver' && !$user->hasSubmittedLicense()) {
            return redirect()->route('altoque.documents');
        }

        return redirect()->intended(route('altoque'));
    }
}
