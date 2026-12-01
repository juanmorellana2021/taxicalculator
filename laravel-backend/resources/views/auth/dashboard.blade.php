@extends('layouts.auth')

@section('title', 'Cuenta verificada · AlToque')

@section('content')
  <h1 class="h4 mb-2">Cuenta verificada</h1>
  <p class="text-secondary">Hola, {{ auth()->user()->name }}. Tu cuenta de conductor está lista.</p>
  <p class="small mb-4">{{ auth()->user()->email }}</p>
  <form method="post" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="btn btn-outline-secondary w-100">Cerrar sesión</button>
  </form>
@endsection