@extends('adminlte::page')

@section('title', 'Asignaciones — Otros Activos')

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb" style="list-style:none;padding:0;margin:0;display:flex;gap:4px;font-size:.8rem;color:#64748b;">
        <li><a href="{{ route('dashboard') }}" style="color:#64748b;text-decoration:none;">Dashboard</a></li>
        <li style="opacity:.4;margin:0 2px;">/</li>
        <li><a href="{{ route('assets.hub') }}" style="color:#64748b;text-decoration:none;">Otros Activos</a></li>
        <li style="opacity:.4;margin:0 2px;">/</li>
        <li style="color:#1e293b;font-weight:600;">Asignaciones</li>
    </ul>
    <a href="{{ route('assets.hub') }}" class="hub-back-btn"><i class="fas fa-arrow-left"></i> Volver</a>
</div>
@stop

@section('content')

<div class="admin-section-header mod-assign-otro mb-4">
    <div class="d-flex align-items-center">
        <div class="asc-icon mr-3"><i class="fas fa-user-tag"></i></div>
        <div class="flex-grow-1">
            <h5 class="asc-title">Asignaciones — Otros Activos</h5>
            <p class="asc-subtitle">Asigne activos generales a colaboradores o áreas</p>
        </div>
        <span class="hub-module-tag hub-tag-assign-o ml-3">Asignaciones</span>
    </div>
</div>

{{-- ── Asignaciones ────────────────────────────────────────────── --}}
<div class="hub-section-card">
    <p class="hub-section-title"><i class="fas fa-user-tag"></i> Asignaciones</p>
    <div class="row">

        @can('assets.assign')
        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.assignments.create') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-plus-circle"></i></div>
                <div class="hub-btn-text">
                    <strong>Nueva Asignación</strong>
                    <small>A colaborador o área</small>
                </div>
            </a>
        </div>

        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.assignments.index') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-th-list"></i></div>
                <div class="hub-btn-text">
                    <strong>Ver Asignaciones</strong>
                    <small>Asignaciones activas</small>
                </div>
            </a>
        </div>

        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.assignments.search') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-search"></i></div>
                <div class="hub-btn-text">
                    <strong>Buscar Destinatario</strong>
                    <small>Colaborador, responsable o área</small>
                </div>
            </a>
        </div>
        @endcan

    </div>
</div>

{{-- ── Actas y Historial ───────────────────────────────────────── --}}
<div class="hub-section-card">
    <p class="hub-section-title"><i class="fas fa-file-signature"></i> Actas y Historial</p>
    <div class="row">

        <div class="col-md-4 mb-3">
            <a href="{{ route('actas.index', ['category' => 'OTRO']) }}" class="hub-btn hub-export">
                <div class="hub-btn-icon"><i class="fas fa-file-alt"></i></div>
                <div class="hub-btn-text">
                    <strong>Actas</strong>
                    <small>Ver y descargar actas</small>
                </div>
            </a>
        </div>

        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.assignments.create') }}?destination=area" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-building"></i></div>
                <div class="hub-btn-text">
                    <strong>Asignar a Área</strong>
                    <small>Activo compartido por departamento</small>
                </div>
            </a>
        </div>

        @can('assets.history.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.history.index') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-history"></i></div>
                <div class="hub-btn-text">
                    <strong>Historial</strong>
                    <small>Movimientos y devoluciones</small>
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
