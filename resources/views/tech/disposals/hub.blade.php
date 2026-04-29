@extends('adminlte::page')
@section('title', 'Bajas TI')

@section('content_header')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><span>Tecnología</span></li>
            <li class="breadcrumb-item active">Bajas TI</li>
        </ol>
    </nav>
@stop

@section('content')

<div class="admin-section-header mb-4" style="border-left-color:var(--ax-danger);">
    <div class="d-flex align-items-center">
        <div class="asc-icon mr-3" style="color:var(--ax-danger);background:var(--ax-danger-bg);border-color:rgba(220,38,38,.2);">
            <i class="fas fa-ban"></i>
        </div>
        <div class="flex-grow-1">
            <h5 class="asc-title">Bajas TI</h5>
            <p class="asc-subtitle">Gestione las bajas y desincorporaciones de activos tecnológicos</p>
        </div>
        <span class="hub-module-tag hub-tag-baja ml-3">BAJA</span>
    </div>
</div>

{{-- ── Gestión de Bajas ────────────────────────────────────────── --}}
<div class="hub-section-card">
    <p class="hub-section-title"><i class="fas fa-ban"></i> Gestión de Bajas</p>
    <div class="row">

        @can('tech.assets.disposal.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.disposals.index') }}" class="hub-btn hub-danger">
                <div class="hub-btn-icon"><i class="fas fa-clipboard-list"></i></div>
                <div class="hub-btn-text">
                    <strong>Solicitudes de Baja</strong>
                    <small>Ver solicitudes registradas</small>
                </div>
            </a>
        </div>
        @endcan

        @can('tech.assets.disposal.request')
        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.disposals.create') }}" class="hub-btn hub-danger">
                <div class="hub-btn-icon"><i class="fas fa-file-medical-alt"></i></div>
                <div class="hub-btn-text">
                    <strong>Nueva Solicitud</strong>
                    <small>Solicitar baja de activo TI</small>
                </div>
            </a>
        </div>
        @endcan

        @can('assets.approve.deletion')
        <div class="col-md-4 mb-3">
            <a href="{{ route('deletion-requests.index', ['filter'=>'pending']) }}" class="hub-btn hub-danger">
                <div class="hub-btn-icon"><i class="fas fa-check-circle"></i></div>
                <div class="hub-btn-text">
                    <strong>Aprobaciones Pendientes</strong>
                    <small>Revisar y aprobar bajas</small>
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

        @can('tech.assets.disposal.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.disposals.index', ['filter'=>'approved']) }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-history"></i></div>
                <div class="hub-btn-text">
                    <strong>Historial de Bajas</strong>
                    <small>Activos aprobados y dados de baja</small>
                </div>
            </a>
        </div>
        @endcan

        @can('assets.approve.deletion')
        <div class="col-md-4 mb-3">
            <a href="{{ route('deletion-requests.index', ['filter'=>'all']) }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-list-alt"></i></div>
                <div class="hub-btn-text">
                    <strong>Todas las Solicitudes</strong>
                    <small>Vista completa del aprobador</small>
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
