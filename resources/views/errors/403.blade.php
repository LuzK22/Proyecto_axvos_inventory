@extends('errors.layout')
@section('code', '403')
@section('title', 'Acceso denegado')
@section('message', 'No tienes permisos para acceder a este recurso. Contacta al administrador si crees que es un error.')
@section('action')
    <a class="btn" href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/') }}">Volver al inicio</a>
@endsection
