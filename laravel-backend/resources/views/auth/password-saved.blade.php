@extends('layouts.auth')

@section('title', 'Contraseña guardada · AlToque')

@section('content')
  <h1 class="h4 mb-2">Contraseña guardada</h1>
  <p class="text-secondary">Tu sesión actual sigue abierta. Para probar la contraseña, cierra sesión y vuelve a ingresar.</p>
  <a class="btn btn-primary w-100" href="{{ route('altoque') }}">Volver a AlToque</a>
  <form method="post" action="{{ route('logout') }}" class="mt-3">
    @csrf
    <button class="btn btn-outline-secondary w-100" type="submit">Cerrar sesión</button>
  </form>
@endsection
