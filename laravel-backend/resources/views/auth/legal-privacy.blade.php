@extends('layouts.auth')

@section('title', 'Aviso de privacidad · AlToque')

@section('content')
  <h1 class="h4">Aviso de privacidad</h1>
  <p class="small text-muted">Versión {{ config('legal.version') }}</p>
  <div style="white-space: pre-wrap">{{ config('legal.privacy') }}</div>
@endsection
