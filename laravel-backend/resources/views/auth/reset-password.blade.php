@extends('layouts.auth')

@section('title', 'Crear contraseña · AlToque')

@section('content')
  <h1 class="h4 mb-2">Crear contraseña</h1>
  <p class="text-secondary small">Usa al menos 12 caracteres, con mayúsculas, minúsculas y números.</p>
  @if ($errors->any())
    <div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>
  @endif
  <form method="post" action="{{ route('password.update') }}" class="d-grid gap-3">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div>
      <label for="email" class="form-label">Correo electrónico</label>
      <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required class="form-control">
    </div>
    <div>
      <label for="password" class="form-label">Contraseña nueva</label>
      <input id="password" name="password" type="password" autocomplete="new-password" required class="form-control">
    </div>
    <div>
      <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
      <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="form-control">
    </div>
    <button class="btn btn-primary" type="submit">Guardar contraseña</button>
  </form>
@endsection
