<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\LegalDocuments;
use App\Support\AccountRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        if ($request->routeIs('admin.*')) {
            return $this->googleDriver($request)->scopes(['email', 'profile'])->redirect();
        }

        return $this->googleDriver($request)
            ->scopes(['email', 'profile'])
            ->redirect();
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $isAdmin = $request->routeIs('admin.*');
        $isDriver = $request->routeIs('driver.*');
        try {
            $googleUser = $this->googleDriver($request)->user();
        } catch (\Exception $e) {
            if ($isAdmin) {
                return redirect()->route('admin.login')
                    ->withErrors(['email' => 'La autenticación con Google falló. Intenta de nuevo.']);
            }

            if ($isDriver) {
                return redirect()->route('driver.login')
                    ->withErrors(['email' => 'La autenticación con Google falló. Intenta de nuevo.']);
            }

            return redirect()->route('altoque')->with('error', 'Google authentication failed. Please try again.');
        }

        if ($isAdmin) {
            return $this->loginAdminWithGoogle($request, $googleUser);
        }

        $signupRole = AccountRole::forRequest($request);
        $user = DB::transaction(function () use ($googleUser, $signupRole): User {
            $user = User::firstOrNew(['email' => mb_strtolower(trim($googleUser->getEmail()))]);

            if (!$user->exists) {
                // Auto-create account on first Google login
                $user->name = $googleUser->getName() ?? $googleUser->getNickname() ?? 'User';
                $user->email = mb_strtolower(trim($googleUser->getEmail()));
                $user->phone = null;
                $user->password = bcrypt(Str::random(64));
                $user->email_verified_at = now(); // Auto-verify email from Google
                $user->role = $signupRole;
                $user->save();
                if (LegalDocuments::enabled()) {
                    LegalDocuments::record($user);
                }
            } else {
                // Update name and mark email as verified if it wasn't already
                $user->update([
                    'name' => $googleUser->getName() ?? $user->name,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ]);
            }

            AccountRole::assign($user, $signupRole);

            return $user;
        });

        Auth::guard('web')->login($user);
        request()->session()->regenerate();

        return redirect()->route('altoque')
            ->with('success', 'Logged in successfully!');
    }

    // Admin and driver hosts use their own callback URLs, which must be registered in the Google console.
    private function googleDriver(Request $request)
    {
        $driver = Socialite::driver('google');

        if ($request->routeIs('admin.*')) {
            return $driver->redirectUrl(route('admin.auth.google.callback'));
        }

        if ($request->routeIs('driver.*')) {
            return $driver->redirectUrl(route('driver.auth.google.callback'));
        }

        return $driver;
    }

    private function loginAdminWithGoogle(Request $request, $googleUser): RedirectResponse
    {
        $email = mb_strtolower(trim((string) $googleUser->getEmail()));
        $admin = User::where('email', $email)->where('is_admin', true)->first();

        if (!$admin) {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Esta cuenta no tiene acceso de administrador.']);
        }

        Auth::guard('web')->login($admin);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }
}
