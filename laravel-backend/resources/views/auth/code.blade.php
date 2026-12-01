@extends('layouts.auth')

@section('title', 'Verificar código · AlToque')

@section('content')
  <h1 class="h4 mb-2">Verifica tu correo</h1>
  <p class="text-secondary small">Enviamos un código de 6 dígitos a tu correo. Revisa también la carpeta de spam.</p>
  @if ($errors->any())
    <div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>
  @endif
  <form method="post" action="{{ route('auth.challenge.verify') }}" class="d-grid gap-3">
    @csrf
    <div>
      <label for="code" class="form-label">Código de verificación</label>
      <input id="code" name="code" class="form-control" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
    </div>
    <button class="btn btn-primary" type="submit">Verificar e ingresar</button>
  </form>
  <p class="small text-center mt-3 mb-0"><a href="{{ route('login') }}">Volver a iniciar sesión</a></p>
@endsection
