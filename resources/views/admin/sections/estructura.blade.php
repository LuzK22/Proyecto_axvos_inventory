@extends('adminlte::page')

@section('title', 'Estructura Organizacional')

@section('content_header')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.hub') }}">Administración</a></li>
            <li class="breadcrumb-item active">Estructura Organizacional</li>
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
            <i class="fas fa-sitemap"></i>
        </div>
        <div>
            <h4 class="admin-section-title">Estructura Organizacional</h4>
            <p class="admin-section-meta">Define la jerarquía de sedes, áreas y los catálogos base del inventario</p>
        </div>
    </div>
</div>

{{-- ── Módulos ──────────────────────────────────────────────────── --}}
<div class="row">

    @can('branches.manage')
    <div class="col-md-6 mb-3">
        <a href="{{ route('branches.index') }}" class="admin-module-card">
            <div class="amc-icon">
                <i class="fas fa-building"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h6 class="amc-title">Sucursales</h6>
                <p class="amc-desc">Sedes y ubicaciones físicas de la organización</p>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>
    @endcan

    @can('assets.assign')
    <div class="col-md-6 mb-3">
        <a href="{{ route('areas.index') }}" class="admin-module-card">
            <div class="amc-icon">
                <i class="fas fa-map-marked-alt"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h6 class="amc-title">Áreas / Pools</h6>
                <p class="amc-desc">Destinos compartidos para asignación de activos sin titular individual</p>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>
    @endcan

    @can('categories.manage')
    <div class="col-md-6 mb-3">
        <a href="{{ route('categories.index') }}" class="admin-module-card">
            <div class="amc-icon">
                <i class="fas fa-folder-open"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h6 class="amc-title">Categorías</h6>
                <p class="amc-desc">Clasificación funcional de los activos del inventario</p>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>
    @endcan

    @can('statuses.manage')
    <div class="col-md-6 mb-3">
        <a href="{{ route('statuses.index') }}" class="admin-module-card">
            <div class="amc-icon">
                <i class="fas fa-toggle-on"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h6 class="amc-title">Estados</h6>
                <p class="amc-desc">Catálogo de estados posibles para los activos del sistema</p>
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
