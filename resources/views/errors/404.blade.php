@extends('errors.layout')
@section('code', '404')
@section('title', 'Página no encontrada')
@section('message', 'La página que buscas no existe o fue movida.')
@section('action')
    <a class="btn" href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/') }}">Volver al inicio</a>
@endsection
