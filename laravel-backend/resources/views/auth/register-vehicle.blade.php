@extends('layouts.auth')

@section('title', 'Tu vehículo · AlToque')

@section('content')
  <h1 class="h4 mb-1">Tu vehículo</h1>
  <p class="text-secondary small mb-4">Paso 2 de 2: completa los datos de tu vehículo.</p>
  <p class="small text-muted">Todos los campos son obligatorios. Estos datos se mostrarán al pasajero cuando se te asigne un viaje.</p>
  <p class="small text-muted">Después de verificar tu correo, deberás subir tu licencia de conducir para recibir viajes.</p>

  @if ($errors->any())
    <div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>
  @endif

  <form method="post" action="{{ route('driver.register.vehicle.store') }}" class="d-grid gap-3">
    @csrf
    @include('altoque.vehicle-fields', ['vehicle' => null])
    @include('auth.legal-checkbox')
    <button type="submit" class="btn btn-primary w-100">Crear cuenta y verificar correo</button>
    <a href="{{ route('driver.register') }}" class="btn btn-outline-secondary w-100">Volver a datos de cuenta</a>
  </form>
@endsection
