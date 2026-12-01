@extends('layouts.auth')

@section('title', 'Ingresar · AlToque')

@section('content')
  <h1 class="h4 mb-1">Ingresar</h1>
  <p class="text-secondary small mb-4">{{ $adminPortal ? 'Acceso para administradores.' : 'Ingresa con tu correo y contraseña. Después recibirás un código de verificación.' }}</p>

  @include('auth.login-form')
  @if ($driverPortal)
    <p class="small text-center mt-2 mb-0">¿Eres pasajero? <a href="{{ config('app.url') }}">Entra desde altoquetaxi.com</a></p>
  @endif
@endsection