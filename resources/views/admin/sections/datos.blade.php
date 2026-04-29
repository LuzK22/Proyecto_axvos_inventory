@extends('adminlte::page')

@section('title', 'Gestión de Datos')

@section('content_header')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.hub') }}">Administración</a></li>
            <li class="breadcrumb-item active">Gestión de Datos</li>
        </ol>
    </nav>
@stop

@section('content')

{{-- ── Cabecera de sección ─────────────────────────────────────── --}}
<div class="admin-section-header mb-4">
    <a href="{{ route('admin.hub') }}" class="admin-back-link mb-3 d-inline-flex">
        <i class="fas fa-arrow-left"></i> Administración
    </a>
    <div class="d-flex align-items-center mt-2">
        <div class="asc-icon mr-3">
            <i class="fas fa-database"></i>
        </div>
        <div>
            <h4 class="admin-section-title">Gestión de Datos</h4>
            <p class="admin-section-meta">Importación masiva de registros y respaldos del sistema</p>
        </div>
    </div>
</div>

{{-- ── Módulos ──────────────────────────────────────────────────── --}}
<div class="row">

    @can('admin.settings')
    <div class="col-md-6 mb-3">
        <a href="{{ route('admin.imports.index') }}" class="admin-module-card">
            <div class="amc-icon">
                <i class="fas fa-file-excel"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h6 class="amc-title">Importación Excel</h6>
                <p class="amc-desc">Carga masiva de activos, colaboradores y catálogos desde hojas de cálculo</p>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>
    @endcan

    @can('admin.backup.manage')
    <div class="col-md-6 mb-3">
        <a href="{{ route('admin.backup.index') }}" class="admin-module-card">
            <div class="amc-icon">
                <i class="fas fa-shield-alt"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h6 class="amc-title">Respaldos</h6>
                <p class="amc-desc">Genera y descarga copias de seguridad de la base de datos del sistema</p>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>
    @endcan

</div>

@stop

@section('css')
@include('partials.hub-css')
@stop
