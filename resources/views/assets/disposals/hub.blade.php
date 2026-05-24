@extends('adminlte::page')

@section('title', 'Bajas — Otros Activos')

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb" style="list-style:none;padding:0;margin:0;display:flex;gap:4px;font-size:.8rem;color:#64748b;">
        <li><a href="{{ route('dashboard') }}" style="color:#64748b;text-decoration:none;">Dashboard</a></li>
        <li style="opacity:.4;margin:0 2px;">/</li>
        <li><a href="{{ route('assets.hub') }}" style="color:#64748b;text-decoration:none;">Otros Activos</a></li>
        <li style="opacity:.4;margin:0 2px;">/</li>
        <li style="color:#1e293b;font-weight:600;">Bajas</li>
    </ul>
    <a href="{{ route('assets.hub') }}" class="hub-back-btn"><i class="fas fa-arrow-left"></i> Volver</a>
</div>
@stop

@section('content')

<div class="admin-section-header mod-disposal mb-4">
    <div class="d-flex align-items-center">
        <div class="asc-icon mr-3"><i class="fas fa-trash"></i></div>
        <div class="flex-grow-1">
            <h5 class="asc-title">Bajas — Otros Activos</h5>
            <p class="asc-subtitle">Gestione las bajas y desincorporaciones de activos generales</p>
        </div>
        <span class="hub-module-tag hub-tag-disposal ml-3">BAJA</span>
    </div>
</div>

{{-- ── Gestión de Bajas ────────────────────────────────────────── --}}
<div class="hub-section-card">
    <p class="hub-section-title"><i class="fas fa-ban"></i> Gestión de Bajas</p>
    <div class="row">

        @can('assets.disposal.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.disposals.index') }}" class="hub-btn hub-danger">
                <div class="hub-btn-icon"><i class="fas fa-clipboard-list"></i></div>
                <div class="hub-btn-text">
                    <strong>Solicitudes de Baja</strong>
                    <small>Ver solicitudes registradas</small>
                </div>
            </a>
        </div>
        @endcan

        @can('assets.disposal.request')
        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.disposals.create') }}" class="hub-btn hub-danger">
                <div class="hub-btn-icon"><i class="fas fa-file-medical-alt"></i></div>
                <div class="hub-btn-text">
                    <strong>Nueva Solicitud</strong>
                    <small>Solicitar baja de activo general</small>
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

        @can('assets.disposal.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.disposals.index', ['filter'=>'approved']) }}" class="hub-btn">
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
