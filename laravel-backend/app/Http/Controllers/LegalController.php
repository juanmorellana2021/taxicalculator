<?php

namespace App\Http\Controllers;

use App\Support\LegalDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LegalController extends Controller
{
    public function terms(): View
    {
        abort_unless(LegalDocuments::enabled() && LegalDocuments::configured(), 503, 'Los tÃ©rminos aÃºn no estÃ¡n disponibles.');

        return view('auth.legal-terms');
    }

    public function privacy(): View
    {
        abort_unless(LegalDocuments::enabled() && LegalDocuments::configured(), 503, 'El aviso de privacidad aÃºn no estÃ¡ disponible.');

        return view('auth.legal-privacy');
    }

    public function show(Request $request): View|RedirectResponse
    {
        abort_unless(LegalDocuments::enabled() && LegalDocuments::configured(), 503, 'Los documentos legales aÃºn no estÃ¡n disponibles.');

        if (LegalDocuments::acceptedBy($request->user())) {
            return redirect()->route('altoque');
        }

        if (config('legal.enforced') && $route = LegalDocuments::onboardingRoute($request->user())) {
            return redirect()->route($route);
        }

        return view('auth.legal-acceptance', ['fingerprint' => LegalDocuments::fingerprint()]);
    }

    public function accept(Request $request): RedirectResponse
    {
        abort_unless(LegalDocuments::enabled() && LegalDocuments::configured(), 503, 'Los documentos legales aÃºn no estÃ¡n disponibles.');
        if (config('legal.enforced') && $route = LegalDocuments::onboardingRoute($request->user())) {
            return redirect()->route($route);
        }

        $validated = $request->validate([
            'accepted' => ['accepted'],
            'fingerprint' => ['required', 'string'],
        ]);
        if (!hash_equals(LegalDocuments::fingerprint(), $validated['fingerprint'])) {
            return redirect()->route('legal.acceptance')->withErrors(['accepted' => 'Los documentos cambiaron. Revisa la versiÃ³n actual antes de aceptar.']);
        }

        LegalDocuments::record($request->user());

        return redirect()->route('altoque');
    }
}
