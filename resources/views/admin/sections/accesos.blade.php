@extends('adminlte::page')

@section('title', 'Accesos y Usuarios')

@section('content_header')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.hub') }}">Administración</a></li>
            <li class="breadcrumb-item active">Accesos y Usuarios</li>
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
            <i class="fas fa-user-shield"></i>
        </div>
        <div>
            <h4 class="admin-section-title">Accesos y Usuarios</h4>
            <p class="admin-section-meta">Controla quién accede al sistema y qué puede hacer en cada módulo</p>
        </div>
    </div>
</div>

{{-- ── Módulos ──────────────────────────────────────────────────── --}}
<div class="row">

    @can('users.manage')

    <div class="col-md-6 mb-3">
        <a href="{{ route('users.index') }}" class="admin-module-card">
            <div class="amc-icon">
                <i class="fas fa-users-cog"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h6 class="amc-title">Usuarios del Sistema</h6>
                <p class="amc-desc">Cuentas de acceso, roles asignados, bloqueos y sesiones activas</p>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>

    <div class="col-md-6 mb-3">
        <a href="{{ route('admin.permissions.index') }}" class="admin-module-card">
            <div class="amc-icon">
                <i class="fas fa-key"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <h6 class="amc-title">Permisos</h6>
                <p class="amc-desc">Matriz de permisos por rol — define qué puede ver y hacer cada perfil</p>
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
