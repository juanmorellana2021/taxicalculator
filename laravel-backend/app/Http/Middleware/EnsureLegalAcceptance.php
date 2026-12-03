<?php

namespace App\Http\Middleware;

use App\Support\LegalDocuments;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLegalAcceptance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!LegalDocuments::enabled()) {
            return $next($request);
        }

        if ($request->routeIs('register', 'register.store', 'driver.register*', 'auth.google.redirect', 'driver.auth.google.redirect')) {
            abort_unless(LegalDocuments::configured(), 503, 'Los documentos legales aún no están disponibles.');
        }

        if (!config('legal.enforced') || !$request->user() || $request->routeIs(
            'admin.*', 'legal.*', 'logout', 'auth.logout',
            'altoque.vehicle.*', 'altoque.documents', 'altoque.api.driver.documents.*'
        )) {
            return $next($request);
        }

        abort_unless(LegalDocuments::configured(), 503, 'Los documentos legales aún no están disponibles.');
        if (LegalDocuments::acceptedBy($request->user())) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Debes revisar y aceptar los documentos legales.'], 403);
        }

        return redirect()->route(LegalDocuments::onboardingRoute($request->user()) ?? 'legal.acceptance');
    }
}
