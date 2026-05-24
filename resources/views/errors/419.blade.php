@extends('errors.layout')
@section('code', '419')
@section('title', 'Sesión expirada')
@section('message', 'Tu sesión ha expirado por inactividad o por seguridad. Vuelve a iniciar sesión para continuar.')
@section('action')
    <a class="btn" href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/') }}">Volver al inicio</a>
@endsection
