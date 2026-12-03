@php($legalUser = auth()->user())
@if ($legalUser && \App\Support\LegalDocuments::enabled() && \App\Support\LegalDocuments::configured() && !\App\Support\LegalDocuments::acceptedBy($legalUser) && !\App\Support\LegalDocuments::onboardingRoute($legalUser))
  <div role="dialog" aria-modal="true" aria-labelledby="legal-modal-title" style="position:fixed;inset:0;z-index:2000;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;padding:1rem">
    <div style="background:#fff;color:#212529;border-radius:12px;max-width:560px;width:100%;max-height:90vh;display:flex;flex-direction:column;padding:1.25rem">
      <h2 id="legal-modal-title" style="font-size:1.2rem">Términos y privacidad</h2>
      <p style="font-size:.85rem;margin-bottom:.5rem">Actualizamos nuestros términos de servicio y aviso de privacidad (versión {{ config('legal.version') }}). Revísalos para continuar.</p>
      <div style="overflow:auto;border:1px solid #dee2e6;border-radius:8px;padding:.75rem;font-size:.85rem;white-space:pre-wrap;margin-bottom:1rem">{{ config('legal.terms') }}

{{ config('legal.privacy') }}</div>
      <form method="post" action="{{ route('legal.accept') }}">
        @csrf
        <input type="hidden" name="fingerprint" value="{{ \App\Support\LegalDocuments::fingerprint() }}">
        <input type="hidden" name="accepted" value="1">
        <button type="submit" class="btn btn-primary w-100">Acepto</button>
      </form>
    </div>
  </div>
@endif
