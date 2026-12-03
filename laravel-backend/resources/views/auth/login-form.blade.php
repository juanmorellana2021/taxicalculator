@if (session('status'))
  <div class="alert alert-success py-2" role="status">{{ session('status') }}</div>
@endif
@if ($errors->any())
  <div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>
@endif

<form method="post" action="{{ route($adminPortal ? 'admin.login.store' : ($driverPortal ? 'driver.login.store' : 'login.store')) }}" class="d-grid gap-3">
  @csrf
  <div>
    <label for="email" class="form-label">Correo electrónico</label>
    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required class="form-control">
  </div>
  <div>
    <label for="password" class="form-label">Contraseña</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required class="form-control">
  </div>
  <a class="small" href="{{ route('password.request') }}">¿Olvidaste tu contraseña o aún no tienes una?</a>
  <button type="submit" class="btn btn-primary w-100">Ingresar</button>
</form>

<div class="d-flex align-items-center gap-2 my-3 text-muted small"><hr class="flex-grow-1 my-0" /><span>o</span><hr class="flex-grow-1 my-0" /></div>
<a href="{{ route($adminPortal ? 'admin.auth.google.redirect' : ($driverPortal ? 'driver.auth.google.redirect' : 'auth.google.redirect')) }}" class="btn btn-dark w-100">
  <i class="bi bi-google me-2" aria-hidden="true"></i>Continuar con Google
</a>
@if (! $adminPortal)
  @if (\App\Support\LegalDocuments::enabled())
    <p class="small text-center mt-2">Antes de continuar con Google, consulta el <a href="{{ route('legal.privacy') }}">aviso de privacidad</a>.</p>
  @endif
  <p class="small text-center mt-4 mb-0">¿Aún no tienes cuenta? <a href="{{ route($driverPortal ? 'driver.register' : 'register') }}">Crear cuenta</a></p>
@endif
