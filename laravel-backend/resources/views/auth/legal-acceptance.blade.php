@extends('layouts.auth')

@section('title', 'Acuerdos · AlToque')

@section('content')
  <h1 class="h4">Revisa los acuerdos</h1>
  <p class="small text-muted">Revisa los documentos antes de acceder a AlToque. Versión {{ config('legal.version') }}.</p>
  @if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
  @endif
  <h2 class="h6">Términos de servicio</h2>
  <div class="mb-3" style="white-space: pre-wrap">{{ config('legal.terms') }}</div>
  <h2 class="h6">Aviso de privacidad</h2>
  <div class="mb-3" style="white-space: pre-wrap">{{ config('legal.privacy') }}</div>
  <form method="post" action="{{ route('legal.accept') }}" class="d-grid gap-3">
    @csrf
    <input type="hidden" name="fingerprint" value="{{ $fingerprint }}">
    <div class="form-check">
      <input id="accepted" name="accepted" value="1" type="checkbox" class="form-check-input" required>
      <label for="accepted" class="form-check-label">Acepto los términos de servicio y confirmo que he leído el aviso de privacidad.</label>
    </div>
    <button class="btn btn-primary" type="submit">Aceptar y continuar</button>
  </form>
  <form method="post" action="{{ route('logout') }}" class="mt-3">
    @csrf
    <button class="btn btn-outline-secondary w-100" type="submit">Cerrar sesión</button>
  </form>
@endsection
