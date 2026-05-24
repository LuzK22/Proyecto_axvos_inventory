@extends('adminlte::page')

@section('title', 'Asignaciones TI')

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb" style="list-style:none;padding:0;margin:0;display:flex;gap:4px;font-size:.8rem;color:#64748b;">
        <li><a href="{{ route('dashboard') }}" style="color:#64748b;text-decoration:none;">Dashboard</a></li>
        <li style="opacity:.4;margin:0 2px;">/</li>
        <li style="color:#1e293b;font-weight:600;">Asignaciones TI</li>
    </ul>
    <a href="{{ route('dashboard') }}" class="hub-back-btn"><i class="fas fa-arrow-left"></i> Volver</a>
</div>
@stop

@section('content')

<div class="admin-section-header mod-assign-ti mb-4">
    <div class="d-flex align-items-center">
        <div class="asc-icon mr-3"><i class="fas fa-user-check"></i></div>
        <div class="flex-grow-1">
            <h5 class="asc-title">Asignaciones TI</h5>
            <p class="asc-subtitle">Asigne y gestione activos tecnológicos a colaboradores</p>
        </div>
        <span class="hub-module-tag hub-tag-assign ml-3">Asignaciones</span>
    </div>
</div>

{{-- ── Asignaciones ────────────────────────────────────────────── --}}
<div class="hub-section-card">
    <p class="hub-section-title"><i class="fas fa-user-check"></i> Asignaciones</p>
    <div class="row">

        @can('tech.assets.assign')
        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.assignments.create') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-plus-circle"></i></div>
                <div class="hub-btn-text">
                    <strong>Nueva Asignación</strong>
                    <small>Asignar activos a colaborador</small>
                </div>
            </a>
        </div>

        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.assignments.index') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-th-list"></i></div>
                <div class="hub-btn-text">
                    <strong>Ver Asignaciones</strong>
                    <small>Activos activos por colaborador</small>
                </div>
            </a>
        </div>

        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.assignments.search') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-search"></i></div>
                <div class="hub-btn-text">
                    <strong>Buscar Colaborador</strong>
                    <small>Colaboradores con activos TI</small>
                </div>
            </a>
        </div>
        @endcan

    </div>
</div>

{{-- ── Actas y Devoluciones ────────────────────────────────────── --}}
<div class="hub-section-card">
    <p class="hub-section-title"><i class="fas fa-file-signature"></i> Actas y Devoluciones</p>
    <div class="row">

        @can('tech.history.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('tech.history.index') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-history"></i></div>
                <div class="hub-btn-text">
                    <strong>Historial de Asignaciones</strong>
                    <small>Devoluciones y movimientos</small>
                </div>
            </a>
        </div>
        @endcan

        <div class="col-md-4 mb-3">
            <a href="{{ route('actas.index', ['category' => 'TI']) }}" class="hub-btn hub-export">
                <div class="hub-btn-icon"><i class="fas fa-file-signature"></i></div>
                <div class="hub-btn-text">
                    <strong>Actas</strong>
                    <small>Entrega · Devolución · Préstamo</small>
                </div>
            </a>
        </div>

    </div>
</div>

@stop

@section('css')
@include('partials.hub-css')
@stop
