@extends('adminlte::page')

@section('title', 'Otros Activos')

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb" style="list-style:none;padding:0;margin:0;display:flex;gap:4px;font-size:.8rem;color:#64748b;">
        <li><a href="{{ route('dashboard') }}" style="color:#64748b;text-decoration:none;">Dashboard</a></li>
        <li style="opacity:.4;margin:0 2px;">/</li>
        <li style="color:#1e293b;font-weight:600;">Otros Activos</li>
    </ul>
    <a href="{{ route('dashboard') }}" class="hub-back-btn"><i class="fas fa-arrow-left"></i> Volver</a>
</div>
@stop

@section('content')

<div class="admin-section-header mod-otro mb-4">
    <div class="d-flex align-items-center">
        <div class="asc-icon mr-3"><i class="fas fa-boxes"></i></div>
        <div class="flex-grow-1">
            <h5 class="asc-title">Otros Activos</h5>
            <p class="asc-subtitle">Administre los activos generales de la organización</p>
        </div>
        <span class="hub-module-tag hub-tag-otros ml-3">OTROS</span>
    </div>
</div>

{{-- ── Activos Generales ───────────────────────────────────────── --}}
<div class="hub-section-card">
    <p class="hub-section-title"><i class="fas fa-boxes"></i> Activos Generales</p>
    <div class="row">

        @can('assets.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.index') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-th-list"></i></div>
                <div class="hub-btn-text">
                    <strong>Listado de Activos</strong>
                    <small>Ver inventario general</small>
                </div>
            </a>
        </div>
        @endcan

        @can('assets.create')
        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.create') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-plus-circle"></i></div>
                <div class="hub-btn-text">
                    <strong>Crear Activo General</strong>
                    <small>Registrar nuevo activo</small>
                </div>
            </a>
        </div>
        @endcan

        @can('assets.history.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.history.index') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-history"></i></div>
                <div class="hub-btn-text">
                    <strong>Historial</strong>
                    <small>Movimientos y cambios</small>
                </div>
            </a>
        </div>
        @endcan

    </div>
</div>

{{-- ── Tipos de Activos ────────────────────────────────────────── --}}
<div class="hub-section-card">
    <p class="hub-section-title"><i class="fas fa-tags"></i> Tipos de Activos</p>
    <div class="row">

        @can('asset-types.create')
        <div class="col-md-4 mb-3">
            <a href="{{ route('asset-types.create', 'OTRO') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-plus-square"></i></div>
                <div class="hub-btn-text">
                    <strong>Crear Tipo</strong>
                    <small>Nuevo tipo de activo</small>
                </div>
            </a>
        </div>
        @endcan

        @can('asset-types.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('asset-types.index', 'OTRO') }}" class="hub-btn">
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

@stop

@section('css')
@include('partials.hub-css')
@stop
