@extends('adminlte::page')

@section('title', 'Activos TI')

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb" style="list-style:none;padding:0;margin:0;display:flex;gap:4px;font-size:.8rem;color:#64748b;">
        <li><a href="{{ route('dashboard') }}" style="color:#64748b;text-decoration:none;">Dashboard</a></li>
        <li style="opacity:.4;margin:0 2px;">/</li>
        <li style="color:#1e293b;font-weight:600;">Activos TI</li>
    </ul>
    <a href="{{ route('dashboard') }}" class="hub-back-btn"><i class="fas fa-arrow-left"></i> Volver</a>
</div>
@stop

@section('content')

<div class="admin-section-header mod-ti mb-4">
    <div class="d-flex align-items-center">
        <div class="asc-icon mr-3"><i class="fas fa-desktop"></i></div>
        <div class="flex-grow-1">
            <h5 class="asc-title">Activos TI</h5>
            <p class="asc-subtitle">Administre los activos tecnológicos de la organización</p>
        </div>
        <span class="hub-module-tag hub-tag-ti ml-3">TI</span>
    </div>
</div>

{{-- ── Activos TI ─────────────────────────────────────────────── --}}
<div class="hub-section-card">
    <p class="hub-section-title"><i class="fas fa-laptop"></i> Activos TI</p>
    <div class="row">

        @can('tech.assets.create')
        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.assets.create') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-plus-circle"></i></div>
                <div class="hub-btn-text">
                    <strong>Crear Activo TI</strong>
                    <small>Registrar nuevo equipo</small>
                </div>
            </a>
        </div>
        @endcan

        @can('tech.assets.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.assets.index') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-th-list"></i></div>
                <div class="hub-btn-text">
                    <strong>Listado de Activos</strong>
                    <small>Ver inventario completo</small>
                </div>
            </a>
        </div>

        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.assets.index') }}?search=1" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-search"></i></div>
                <div class="hub-btn-text">
                    <strong>Buscar Activo</strong>
                    <small>Por serial, marca o código</small>
                </div>
            </a>
        </div>
        @endcan

    </div>
</div>

{{-- ── Tipos de Activo TI ─────────────────────────────────────── --}}
<div class="hub-section-card">
    <p class="hub-section-title"><i class="fas fa-tags"></i> Tipos de Activo TI</p>
    <div class="row">

        @can('tech.types.create')
        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.types.create') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-plus-square"></i></div>
                <div class="hub-btn-text">
                    <strong>Crear Tipo</strong>
                    <small>Nuevo tipo de activo TI</small>
                </div>
            </a>
        </div>
        @endcan

        @can('tech.types.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.types.index') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-list-alt"></i></div>
                <div class="hub-btn-text">
                    <strong>Listado de Tipos</strong>
                    <small>Ver y gestionar tipos</small>
                </div>
            </a>
        </div>
        @endcan

    </div>
</div>

{{-- ── Historial ───────────────────────────────────────────────── --}}
<div class="hub-section-card">
    <p class="hub-section-title"><i class="fas fa-history"></i> Historial</p>
    <div class="row">

        @can('tech.history.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.assets.history.index') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-history"></i></div>
                <div class="hub-btn-text">
                    <strong>Historial de Activos</strong>
                    <small>Movimientos y asignaciones</small>
                </div>
            </a>
        </div>
        @endcan

    </div>
</div>

@stop

@section('css')
@include('partials.hub-css')
@stop
