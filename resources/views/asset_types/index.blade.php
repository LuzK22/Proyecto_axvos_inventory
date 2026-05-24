@extends('adminlte::page')

@section('title', 'Tipos de Activo ' . ($category === 'TI' ? 'TI' : 'General'))

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        @if($category === 'TI')
            <li><a href="{{ route('tech.assets.hub') }}">Activos TI</a></li>
        @else
            <li><a href="{{ route('assets.hub') }}">Otros Activos</a></li>
        @endif
        <li class="active">Tipos de Activo</li>
    </ul>
    <div class="d-flex" style="gap:6px;">
        @if($category === 'TI')
            @can('tech.types.create')
                <a href="{{ route('tech.types.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
                    <i class="fas fa-plus"></i> Nuevo Tipo
                </a>
            @endcan
            <a href="{{ route('tech.assets.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        @else
            @can('asset-types.create')
                <a href="{{ route('asset-types.create', 'OTRO') }}" class="btn-corp btn-corp-primary btn-corp-sm">
                    <i class="fas fa-plus"></i> Nuevo Tipo
                </a>
            @endcan
            <a href="{{ route('assets.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        @endif
    </div>
</div>
@stop

@section('content')

@include('partials._alerts')

<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-tags"></i>
            Tipos de Activo
        </span>
        <div class="d-flex align-items-center" style="gap:6px;">
            <span class="bs bs-gray">{{ $category }}</span>
            <span class="bs bs-gray">{{ $types->count() }}</span>
        </div>
    </div>

    @if($types->isEmpty())
        <div class="corp-empty">
            <i class="fas fa-tags"></i>
            <h6>Sin tipos registrados</h6>
            <p>No hay tipos de activo para <strong>{{ $category }}</strong>.</p>
            @if($category === 'TI')
                @can('tech.types.create')
                    <a href="{{ route('tech.types.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
                        <i class="fas fa-plus"></i> Crear primer tipo
                    </a>
                @endcan
            @else
                @can('asset-types.create')
                    <a href="{{ route('asset-types.create', 'OTRO') }}" class="btn-corp btn-corp-primary btn-corp-sm">
                        <i class="fas fa-plus"></i> Crear primer tipo
                    </a>
                @endcan
            @endif
        </div>
    @else
    <div class="table-responsive">
        <table class="corp-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Subcategoría</th>
                    <th>Código / Prefijo</th>
                    <th>Creado por</th>
                    <th class="text-center">Estado</th>
                    <th class="text-right" style="width:60px;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($types as $type)
                <tr>
                    <td style="font-weight:600;font-size:.85rem;">{{ $type->name }}</td>
                    <td>
                        @if($type->subcategory)
                            <span class="bs bs-gray">{{ $type->subcategory }}</span>
                        @else
                            <span style="color:var(--corp-muted-light);">—</span>
                        @endif
                    </td>
                    <td class="td-code">{{ $type->prefix ?? $type->code }}</td>
                    <td style="font-size:.78rem;color:var(--corp-muted);">{{ $type->creator->name ?? '—' }}</td>
                    <td class="text-center">
                        <span class="bs {{ $type->active ? 'bs-success' : 'bs-gray' }}">
                            {{ $type->active ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td class="text-right">
                        <a href="{{ route('asset-types.edit', $type) }}" class="btn-corp-icon" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

@stop
