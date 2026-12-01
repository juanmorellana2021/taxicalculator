@extends('layouts.auth')

@section('title', 'Recuperar contraseña · AlToque')

@section('content')
  <h1 class="h4 mb-2">Crear o recuperar contraseña</h1>
  <p class="text-secondary small">Te enviaremos un enlace para crear o cambiar tu contraseña. Revisa también la carpeta de spam.</p>
  @if (session('status'))
    <div class="alert alert-success py-2" role="status">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>
  @endif
  <form method="post" action="{{ route('password.email') }}" class="d-grid gap-3">
    @csrf
    <div>
      <label for="email" class="form-label">Correo electrónico</label>
      <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus class="form-control">
    </div>
    <button class="btn btn-primary" type="submit">Enviar enlace</button>
  </form>
  <p class="small text-center mt-3 mb-0"><a href="{{ route('login') }}">Volver a ingresar</a></p>
@endsection
