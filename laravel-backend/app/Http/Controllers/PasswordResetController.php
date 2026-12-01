<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email:rfc', 'max:254']]);
        Password::sendResetLink(['email' => mb_strtolower(trim($validated['email']))]);

        return back()->with('status', 'Si existe una cuenta con ese correo, recibirás un enlace para crear o cambiar tu contraseña.');
    }

    public function resetForm(Request $request, string $token): Response
    {
        return response()->view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')])
            ->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function reset(Request $request): RedirectResponse|View
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)->letters()->mixedCase()->numbers()],
        ]);
        $validated['email'] = mb_strtolower(trim($validated['email']));

        $status = Password::reset($validated, function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'El enlace no es válido o ha expirado. Solicita uno nuevo.'])->onlyInput('email');
        }

        if ($request->user()) {
            return view('auth.password-saved');
        }

        return redirect()->route('login')->with('status', 'Contraseña guardada. Inicia sesión para recibir tu código.');
    }
}
