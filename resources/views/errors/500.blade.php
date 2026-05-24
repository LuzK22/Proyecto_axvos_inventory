@extends('errors.layout')
@section('code', '500')
@section('title', 'Error interno')
@section('message', 'Ocurrió un problema inesperado en el servidor. Nuestro equipo ya fue notificado.')
@section('action')
    <a class="btn" href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/') }}">Volver al inicio</a>
@endsection
