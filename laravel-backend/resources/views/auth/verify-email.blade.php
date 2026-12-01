@extends('layouts.auth')

@section('title', 'Verificar correo · AlToque')

@section('content')
  <h1 class="h4 mb-2">Revisa tu correo</h1>
  <p class="text-secondary">Enviamos un enlace de confirmación a <strong>{{ auth()->user()->email }}</strong>. Confírmalo para activar la cuenta.</p>

  @if (session('status') === 'verification-link-sent')
    <div class="alert alert-success py-2" role="status">Enlace de verificación enviado.</div>
  @endif

  <form method="post" action="{{ route('verification.send') }}" class="d-grid gap-2">
    @csrf
    <button type="submit" class="btn btn-primary">Reenviar enlace</button>
  </form>
  <form method="post" action="{{ route('logout') }}" class="mt-3 text-center">
    @csrf
    <button type="submit" class="btn btn-link btn-sm">Cerrar sesión</button>
  </form>
@endsection