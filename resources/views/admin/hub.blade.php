@extends('adminlte::page')

@section('title', 'Administración')

@section('content_header')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item active">Administración</li>
        </ol>
    </nav>
@stop

@section('content')

{{-- ── Cabecera ────────────────────────────────────────────────── --}}
<div class="admin-section-header mb-4">
    <div class="d-flex align-items-center">
        <div class="asc-icon mr-3" style="width:52px;height:52px;">
            <i class="fas fa-shield-alt"></i>
        </div>
        <div>
            <h4 class="admin-section-title">Administración</h4>
            <p class="admin-section-meta">Selecciona una sección para gestionar sus módulos</p>
        </div>
    </div>
</div>

{{-- ── Grid Nivel 1 — Secciones ───────────────────────────────── --}}
<div class="row">

    {{-- 1. Accesos y Usuarios --}}
    @canany(['users.manage'])
    <div class="col-md-6 mb-4">
        <a href="{{ route('admin.sections.accesos') }}" class="admin-section-card">
            <div class="asc-icon">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h5 class="asc-title">Accesos y Usuarios</h5>
                <p class="asc-subtitle">Controla quién accede al sistema y qué puede hacer en cada módulo</p>
                <span class="asc-modules">Usuarios &middot; Permisos</span>
            </div>
            <i class="fas fa-chevron-right asc-arrow"></i>
        </a>
    </div>
    @endcanany

    {{-- 2. Estructura Organizacional --}}
    @canany(['branches.manage', 'categories.manage', 'statuses.manage', 'assets.assign'])
    <div class="col-md-6 mb-4">
        <a href="{{ route('admin.sections.estructura') }}" class="admin-section-card">
            <div class="asc-icon">
                <i class="fas fa-sitemap"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h5 class="asc-title">Estructura Organizacional</h5>
                <p class="asc-subtitle">Define la jerarquía de sedes, áreas y los catálogos del inventario</p>
                <span class="asc-modules">Sucursales &middot; Áreas / Pools &middot; Categorías &middot; Estados</span>
            </div>
            <i class="fas fa-chevron-right asc-arrow"></i>
        </a>
    </div>
    @endcanany

    {{-- 3. Configuración del Sistema --}}
    @canany(['admin.settings'])
    <div class="col-md-6 mb-4">
        <a href="{{ route('admin.sections.configuracion') }}" class="admin-section-card">
            <div class="asc-icon">
                <i class="fas fa-sliders-h"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h5 class="asc-title">Configuración del Sistema</h5>
                <p class="asc-subtitle">Parámetros generales, plantillas de documentos y proveedores</p>
                <span class="asc-modules">Configuración &middot; Plantillas &middot; Proveedores</span>
            </div>
            <i class="fas fa-chevron-right asc-arrow"></i>
        </a>
    </div>
    @endcanany

    {{-- 4. Gestión de Datos --}}
    @canany(['admin.settings', 'admin.backup.manage'])
    <div class="col-md-6 mb-4">
        <a href="{{ route('admin.sections.datos') }}" class="admin-section-card">
            <div class="asc-icon">
                <i class="fas fa-database"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h5 class="asc-title">Gestión de Datos</h5>
                <p class="asc-subtitle">Importación masiva de registros y respaldos del sistema</p>
                <span class="asc-modules">Importación Excel &middot; Respaldos</span>
            </div>
            <i class="fas fa-chevron-right asc-arrow"></i>
        </a>
    </div>
    @endcanany

</div>

@stop

@section('css')
@include('partials.hub-css')
@stop
