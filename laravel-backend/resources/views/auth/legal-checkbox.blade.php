@if (\App\Support\LegalDocuments::enabled())
  <div class="form-check">
    <input id="legal_accepted" name="legal_accepted" value="1" type="checkbox" class="form-check-input" required>
    <label for="legal_accepted" class="form-check-label">Acepto los <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">términos de servicio</a> y el <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">aviso de privacidad</a>.</label>
  </div>
@endif
