@extends('layouts.auth')

@section('title', 'Términos de servicio · AlToque')

@section('content')
  <h1 class="h4">Términos de servicio</h1>
  <p class="small text-muted">Versión {{ config('legal.version') }}</p>
  <div style="white-space: pre-wrap">{{ config('legal.terms') }}</div>
@endsection
