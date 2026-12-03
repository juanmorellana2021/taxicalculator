<?php

namespace App\Http\Controllers;

use App\Models\DriverSetting;
use App\Models\User;
use App\Support\LegalDocuments;
use App\Support\AccountRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            if ($request->routeIs('driver.*')) {
                return redirect()->route('altoque');
            }

            return redirect()->route(auth()->user()->hasVerifiedEmail() ? 'dashboard' : 'verification.notice');
        }

        return view('auth.login', [
            'adminPortal' => $request->routeIs('admin.*'),
            'driverPortal' => $request->routeIs('driver.*'),
        ]);
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route(auth()->user()->hasVerifiedEmail() ? 'dashboard' : 'verification.notice');
        }

        return view('auth.register', ['driverPortal' => $request->routeIs('driver.*')]);
    }

    public function register(Request $request): RedirectResponse
    {
        $role = AccountRole::forRequest($request);
        $rules = $this->registrationRules();
        if ($role === 'driver') {
            $rules += DriverSetting::vehicleRules();
        }
        $validated = $request->validate($rules + $this->legalRules());

        return $this->createAccount($request, $validated, $role);
    }

    public function startDriverRegistration(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->registrationRules());
        $validated['password'] = Hash::make($validated['password']);
        $request->session()->put('driver_registration', $validated);

        return redirect()->route('driver.register.vehicle');
    }

    public function showDriverVehicle(Request $request): View|RedirectResponse
    {
        if (!$request->session()->has('driver_registration')) {
            return redirect()->route('driver.register');
        }

        return view('auth.register-vehicle');
    }

    public function completeDriverRegistration(Request $request): RedirectResponse
    {
        $account = $request->session()->get('driver_registration');
        if (!$account) {
            return redirect()->route('driver.register')
                ->withErrors(['email' => 'Completa primero los datos de tu cuenta.']);
        }

        $emailValidator = Validator::make($account, [
            'email' => $this->registrationRules()['email'],
        ]);
        if ($emailValidator->fails()) {
            $request->session()->forget('driver_registration');

            return redirect()->route('driver.register')
                ->withErrors($emailValidator)
                ->withInput(['name' => $account['name'], 'email' => $account['email']]);
        }

        $vehicle = $request->validate(DriverSetting::vehicleRules() + $this->legalRules());

        return $this->createAccount($request, $account + $vehicle, 'driver');
    }

    private function legalRules(): array
    {
        return LegalDocuments::enabled() ? ['legal_accepted' => ['accepted']] : [];
    }

    private function registrationRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:254', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()],
        ];
    }

    private function createAccount(Request $request, array $validated, string $role): RedirectResponse
    {
        $user = DB::transaction(function () use ($validated, $role): User {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => mb_strtolower(trim($validated['email'])),
                'password' => $validated['password'],
                'role' => $role,
            ]);

            if ($user->role === 'driver') {
                $user->driverSettings()->create([
                    'base_fare' => 8,
                    'per_km_rate' => 3.5,
                    'waiting_rate' => 0.8,
                    'airport_fee' => 10,
                    'terrain_factor' => 1.5,
                    'trip_type' => 'standard',
                    'fuel_factor' => 1.15,
                    'night_multiplier' => 1.2,
                    'waiting_minutes' => 0,
                ] + array_intersect_key($validated, DriverSetting::vehicleRules()));
            }

            if (LegalDocuments::enabled()) {
                LegalDocuments::record($user);
            }

            return $user;
        });

        if ($role === 'driver') {
            $request->session()->forget('driver_registration');
        }

        if (!app(PasswordChallengeController::class)->start($request, $user)) {
            return redirect()->route('login')->withErrors(['email' => 'No se pudo enviar el código. Intenta iniciar sesión nuevamente.']);
        }

        return redirect()->route('auth.challenge');
    }

    public function passwordLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'password' => ['required', 'string'],
        ]);
        $validated['email'] = mb_strtolower(trim($validated['email']));

        $user = User::where('email', $validated['email'])->first();
        if (!$user || !$user->password || !Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['email' => 'El correo o la contraseña no son correctos.'])->onlyInput('email');
        }

        $admin = $request->routeIs('admin.*');
        if ($admin && !$user->is_admin) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Esta cuenta no tiene acceso de administrador.'])->onlyInput('email');
        }

        if (!app(PasswordChallengeController::class)->start($request, $user, $admin)) {
            return back()->withErrors(['email' => 'No se pudo enviar el código. Espera un momento y vuelve a intentarlo.'])->onlyInput('email');
        }

        return redirect()->route('auth.challenge');
    }

    public function logoutPage(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['success' => true]);
    }
}
