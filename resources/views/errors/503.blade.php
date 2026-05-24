@extends('errors.layout')
@section('code', '503')
@section('title', 'En mantenimiento')
@section('message', 'AXVOS INVENTORY está temporalmente fuera de servicio por mantenimiento programado. Vuelve en unos minutos.')
@section('action')
    <a class="btn" href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/') }}">Reintentar</a>
@endsection
