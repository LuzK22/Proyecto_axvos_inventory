@extends('adminlte::page')

@section('title', 'Configuración del Sistema')

@section('content_header')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.hub') }}">Administración</a></li>
            <li class="breadcrumb-item active">Configuración del Sistema</li>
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
            <i class="fas fa-sliders-h"></i>
        </div>
        <div>
            <h4 class="admin-section-title">Configuración del Sistema</h4>
            <p class="admin-section-meta">Parámetros generales, plantillas de documentos y datos maestros</p>
        </div>
    </div>
</div>

{{-- ── Módulos ──────────────────────────────────────────────────── --}}
@can('admin.settings')
<div class="row">

    <div class="col-md-6 mb-3">
        <a href="{{ route('admin.settings') }}" class="admin-module-card">
            <div class="amc-icon">
                <i class="fas fa-cog"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h6 class="amc-title">Configuración General</h6>
                <p class="amc-desc">Datos de la empresa, logo, nombre del sistema y parámetros globales</p>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>

    <div class="col-md-6 mb-3">
        <a href="{{ route('admin.assignment-templates.index') }}" class="admin-module-card">
            <div class="amc-icon">
                <i class="fas fa-layer-group"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h6 class="amc-title">Plantillas de Asignación</h6>
                <p class="amc-desc">Reglas de equipamiento estándar por modalidad de trabajo o cargo</p>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>

    <div class="col-md-6 mb-3">
        <a href="{{ route('admin.acta-templates.index') }}" class="admin-module-card">
            <div class="amc-icon">
                <i class="fas fa-file-signature"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h6 class="amc-title">Plantillas de Actas</h6>
                <p class="amc-desc">Plantillas Excel para actas de entrega, devolución y préstamo</p>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>

    <div class="col-md-6 mb-3">
        <a href="{{ route('admin.providers.index') }}" class="admin-module-card">
            <div class="amc-icon">
                <i class="fas fa-truck"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h6 class="amc-title">Proveedores</h6>
                <p class="amc-desc">Registro formal de proveedores de equipos, servicios y mantenimiento</p>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>

</div>
@endcan

@stop

@section('css')
@include('partials.hub-css')
@stop
