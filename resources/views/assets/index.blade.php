@extends('adminlte::page')

@section('title', 'Otros Activos')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('assets.hub') }}">Otros Activos</a></li>
        <li class="active">Listado</li>
    </ul>
    <div class="d-flex" style="gap:6px;">
        @can('assets.create')
            <a href="{{ route('assets.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
                <i class="fas fa-plus"></i> Registrar Activo
            </a>
        @endcan
        <a href="{{ route('assets.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
            <i class="fas fa-arrow-left"></i> Hub
        </a>
    </div>
</div>
@stop

@section('content')
@include('partials._alerts')

{{-- Filtros --}}
<form method="GET" action="{{ route('assets.index') }}">
<div class="corp-filter-card">
    <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
        <input type="text" name="q" class="form-control form-control-sm"
               placeholder="Código, marca, serial..." style="max-width:220px;"
               value="{{ request('q') }}">
        <select name="subcategory" class="form-control form-control-sm" style="max-width:160px;">
            <option value="">Todas las subcategorías</option>
            @foreach($subcategories as $sub)
                <option value="{{ $sub }}" {{ request('subcategory') === $sub ? 'selected' : '' }}>{{ $sub }}</option>
            @endforeach
        </select>
        <select name="status" class="form-control form-control-sm" style="max-width:150px;">
            <option value="">Todos los estados</option>
            @foreach($statuses as $s)
                <option value="{{ $s->name }}" {{ request('status') === $s->name ? 'selected' : '' }}>{{ $s->name }}</option>
            @endforeach
        </select>
        <select name="branch" class="form-control form-control-sm" style="max-width:160px;">
            <option value="">Todas las sucursales</option>
            @foreach($branches as $b)
                <option value="{{ $b->id }}" {{ request('branch') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-search"></i> Filtrar
        </button>
        @if(request()->hasAny(['q','status','branch','subcategory']))
            <a href="{{ route('assets.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                <i class="fas fa-times"></i> Limpiar
            </a>
        @endif
    </div>
</div>
</form>

{{-- Tabla --}}
<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-boxes"></i> Otros Activos
        </span>
        <span class="bs bs-gray">{{ $assets->total() }}</span>
    </div>

    @if($assets->isEmpty())
        <div class="corp-empty">
            <i class="fas fa-box-open"></i>
            <h6>Sin activos registrados</h6>
            <p>No hay activos que coincidan con los filtros aplicados.</p>
            @can('assets.create')
                <a href="{{ route('assets.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
                    <i class="fas fa-plus"></i> Registrar primer activo
                </a>
            @endcan
        </div>
    @else
    <div class="table-responsive">
        <table class="corp-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Nombre / Tipo</th>
                    <th>Subcategoría</th>
                    <th>Marca / Modelo</th>
                    <th>Serial</th>
                    <th>Estado</th>
                    <th>Sucursal</th>
                    <th class="text-right" style="width:70px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($assets as $asset)
                @php
                    $bsStatus = match($asset->status?->name ?? '') {
                        'Disponible'    => 'bs-success',
                        'Asignado'      => 'bs-primary',
                        'Préstamo'      => 'bs-warning',
                        'Baja'          => 'bs-danger',
                        'En Garantía', 'En Traslado' => 'bs-info',
                        'Mantenimiento' => 'bs-warning',
                        'Donado', 'Vendido' => 'bs-gray',
                        default         => 'bs-gray',
                    };
                @endphp
                <tr>
                    <td class="td-code">
                        <a href="{{ route('assets.show', $asset) }}" style="color:var(--corp-primary);text-decoration:none;">
                            {{ $asset->internal_code ?? '—' }}
                        </a>
                    </td>
                    <td style="font-weight:600;font-size:.82rem;">{{ $asset->type?->name ?? '—' }}</td>
                    <td>
                        @if($asset->type?->subcategory)
                            <span class="bs bs-gray">{{ $asset->type->subcategory }}</span>
                        @else
                            <span style="color:var(--corp-muted-light);">—</span>
                        @endif
                    </td>
                    <td>{{ trim(($asset->brand ?? '') . ' ' . ($asset->model ?? '')) ?: '—' }}</td>
                    <td><code style="font-size:.75rem;">{{ $asset->serial ?? '—' }}</code></td>
                    <td>
                        @if($asset->status)
                            <span class="bs {{ $bsStatus }}">{{ $asset->status->name }}</span>
                        @else
                            <span style="color:var(--corp-muted-light);">—</span>
                        @endif
                    </td>
                    <td>{{ $asset->branch?->name ?? '—' }}</td>
                    <td class="text-right">
                        <a href="{{ route('assets.show', $asset) }}" class="btn-corp-icon" title="Ver detalle">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    @if($assets->hasPages())
    <div class="corp-card-footer d-flex justify-content-between align-items-center">
        <span>Mostrando {{ $assets->firstItem() }}–{{ $assets->lastItem() }} de {{ $assets->total() }} activos</span>
        {{ $assets->withQueryString()->links() }}
    </div>
    @endif
</div>
@stop
