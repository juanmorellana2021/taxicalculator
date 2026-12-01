@extends('layouts.auth')

@section('title', 'Elige tu modo')

@section('content')
  <h1 class="h4 fw-bold mb-1">Elige tu modo</h1>
  <p class="text-muted small mb-4">Tu cuenta sirve para los dos. Cada modo se abre en su propia dirección.</p>

  <div class="d-grid gap-3">
    <a class="btn btn-outline-primary text-start p-3 {{ $currentMode === 'passenger' ? 'active' : '' }}" href="{{ $passengerUrl }}" @if ($currentMode === 'passenger') aria-current="page" @endif>
      <span class="d-block fw-semibold"><i class="bi bi-person me-2" aria-hidden="true"></i>Pasajero</span>
      <span class="d-block small">Pide un taxi desde altoquetaxi.com</span>
    </a>

    @if ($driverUrl)
      <a class="btn btn-outline-dark text-start p-3 {{ $currentMode === 'driver' ? 'active' : '' }}" href="{{ $driverUrl }}" @if ($currentMode === 'driver') aria-current="page" @endif>
        <span class="d-block fw-semibold"><i class="bi bi-person-badge me-2" aria-hidden="true"></i>Conductor</span>
        <span class="d-block small">Recibe viajes desde driver.altoquetaxi.com</span>
      </a>
    @endif
  </div>

  <a class="btn btn-link w-100 mt-3" href="{{ $currentMode === 'driver' ? $driverUrl : $passengerUrl }}">Volver al mapa</a>
@endsection
