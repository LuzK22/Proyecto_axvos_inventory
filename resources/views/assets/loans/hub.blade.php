@extends('adminlte::page')
@section('title', 'Préstamos — Otros Activos')

@section('content_header')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><span>Otros Activos</span></li>
            <li class="breadcrumb-item active">Préstamos</li>
        </ol>
    </nav>
@stop

@section('content')

<div class="admin-section-header mb-4">
    <div class="d-flex align-items-center">
        <div class="asc-icon mr-3"><i class="fas fa-handshake"></i></div>
        <div class="flex-grow-1">
            <h5 class="asc-title">Préstamos — Otros Activos</h5>
            <p class="asc-subtitle">Préstamos temporales de mobiliario, enseres y otros activos</p>
        </div>
        <span class="hub-module-tag hub-tag-otros ml-3">OTROS</span>
    </div>
</div>

{{-- ── Préstamos ───────────────────────────────────────────────── --}}
<div class="hub-section-card">
    <p class="hub-section-title"><i class="fas fa-handshake"></i> Préstamos</p>
    <div class="row">

        @can('assets.assign')
        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.loans.create') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-plus-circle"></i></div>
                <div class="hub-btn-text">
                    <strong>Nuevo Préstamo</strong>
                    <small>Registrar préstamo temporal</small>
                </div>
            </a>
        </div>
        @endcan

        @can('assets.view')
        <div class="col-md-4 mb-3">
            <a href="{{ route('assets.loans.index') }}" class="hub-btn">
                <div class="hub-btn-icon"><i class="fas fa-list"></i></div>
                <div class="hub-btn-text">
                    <strong>Préstamos Activos</strong>
                    <small>Ver y filtrar por estado</small>
                </div>
            </a>
        </div>

        <div class="col-md-4 mb-3">
            <a href="#" class="hub-btn hub-export"
               data-toggle="modal" data-target="#modalExportLoans">
                <div class="hub-btn-icon"><i class="fas fa-file-csv"></i></div>
                <div class="hub-btn-text">
                    <strong>Exportar Excel</strong>
                    <small>Elige qué préstamos descargar</small>
                </div>
            </a>
        </div>
        @endcan

    </div>
</div>

{{-- Modal exportar --}}
<div class="modal fade" id="modalExportLoans" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title font-weight-bold">
                    <i class="fas fa-file-csv mr-1 text-success"></i> Exportar Préstamos
                </h6>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-3">
                <p class="text-muted small mb-3">Selecciona qué préstamos quieres descargar:</p>
                <div class="list-group list-group-flush">
                    <a href="{{ route('assets.loans.export', ['filter'=>'activo']) }}"
                       class="list-group-item list-group-item-action py-2 px-3">
                        <i class="fas fa-handshake mr-2 text-primary"></i> Solo <strong>Activos</strong>
                    </a>
                    <a href="{{ route('assets.loans.export', ['filter'=>'vencido']) }}"
                       class="list-group-item list-group-item-action py-2 px-3">
                        <i class="fas fa-exclamation-triangle mr-2 text-danger"></i> Solo <strong>Vencidos</strong>
                    </a>
                    <a href="{{ route('assets.loans.export', ['filter'=>'devuelto']) }}"
                       class="list-group-item list-group-item-action py-2 px-3">
                        <i class="fas fa-undo mr-2 text-secondary"></i> Solo <strong>Devueltos</strong>
                    </a>
                    <a href="{{ route('assets.loans.export') }}"
                       class="list-group-item list-group-item-action py-2 px-3">
                        <i class="fas fa-list mr-2 text-success"></i> <strong>Todos</strong> los préstamos
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@stop

@section('css')
@include('partials.hub-css')
@stop
