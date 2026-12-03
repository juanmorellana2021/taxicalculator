@extends('layouts.auth')

@section('title', 'Crear cuenta · AlToque')

@section('content')
  <h1 class="h4 mb-1">Crear cuenta</h1>
  <p class="text-secondary small mb-4">{{ $driverPortal ? 'Paso 1 de 2: crea tu cuenta de conductor.' : 'Registra tu cuenta.' }}</p>
  @if (\App\Support\LegalDocuments::enabled())
    <p class="small">Antes de proporcionar tus datos, consulta el <a href="{{ route('legal.privacy') }}">aviso de privacidad</a>.</p>
  @endif

  @if ($errors->any())
    <div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>
  @endif

  @if ($driverPortal)
    <p class="small text-muted">Todos los campos son obligatorios.</p>
    @if (session()->has('driver_registration'))
      <p class="small text-muted">Por seguridad, vuelve a ingresar tu contraseña para continuar.</p>
    @endif
  @endif
  <form method="post" action="{{ route($driverPortal ? 'driver.register.account' : 'register.store') }}" class="d-grid gap-3">
    @csrf
    <div>
      <label for="name" class="form-label">Nombre completo</label>
      <input id="name" name="name" type="text" value="{{ old('name', $driverPortal ? session('driver_registration.name') : null) }}" autocomplete="name" required autofocus class="form-control">
    </div>
    <div>
      <label for="email" class="form-label">Correo electrónico</label>
      <input id="email" name="email" type="email" value="{{ old('email', $driverPortal ? session('driver_registration.email') : null) }}" autocomplete="email" required class="form-control">
    </div>
    <div>
      <label for="password" class="form-label">Contraseña</label>
      <input id="password" name="password" type="password" autocomplete="new-password" required class="form-control">
      @if ($driverPortal)
        <p class="form-text mb-0">Al menos 12 caracteres, con mayúsculas, minúsculas y números.</p>
      @endif
    </div>
    <div>
      <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
      <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="form-control">
    </div>
    @if (!$driverPortal)
      @include('auth.legal-checkbox')
    @endif
    <button type="submit" class="btn btn-primary w-100">{{ $driverPortal ? 'Continuar' : 'Crear cuenta y verificar correo' }}</button>
  </form>

  <div class="d-flex align-items-center gap-2 my-3 text-muted small"><hr class="flex-grow-1 my-0" /><span>o</span><hr class="flex-grow-1 my-0" /></div>
  <a href="{{ route($driverPortal ? 'driver.auth.google.redirect' : 'auth.google.redirect') }}" class="btn btn-dark w-100">
    <i class="bi bi-google me-2" aria-hidden="true"></i>Continuar con Google
  </a>
  @if (\App\Support\LegalDocuments::enabled())
    <p class="small text-muted mt-2 mb-0">Al continuar con Google aceptas los <a href="{{ route('legal.terms') }}">términos</a> y el <a href="{{ route('legal.privacy') }}">aviso de privacidad</a>.</p>
  @endif
  @if ($driverPortal)
    <p class="small text-muted mt-2 mb-0">Si continúas con Google, completarás los datos del vehículo después de ingresar.</p>
  @endif
  <p class="small text-center mt-4 mb-0">¿Ya tienes cuenta? <a href="{{ route($driverPortal ? 'driver.login' : 'login') }}">Ingresar</a></p>
@endsection