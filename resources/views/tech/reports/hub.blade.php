@extends('adminlte::page')
@section('title', 'Reportes TI')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('tech.assets.hub') }}">Activos TI</a></li>
        <li class="active">Reportes</li>
    </ul>
    <a href="{{ route('tech.assets.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')
@include('partials._alerts')

@php
    $statusIds = \App\Models\Status::whereIn('name', ['Asignado','Disponible','Baja'])->pluck('id','name');
@endphp

{{-- Tabs de estado --}}
<div class="corp-tabs">
    <a href="{{ route('tech.reports.index') }}"
       class="corp-tab {{ !request()->hasAny(['status_id','property_type']) ? 'active' : '' }}">
        Total <span class="tab-count">{{ $stats['total'] }}</span>
    </a>
    <a href="{{ route('tech.reports.index', array_merge(request()->all(), ['status_id' => $statusIds['Asignado'] ?? ''])) }}"
       class="corp-tab {{ request('status_id') == ($statusIds['Asignado'] ?? '') ? 'active' : '' }}">
        <i class="fas fa-user-tag"></i> Asignados <span class="tab-count">{{ $stats['asignados'] }}</span>
    </a>
    <a href="{{ route('tech.reports.index', array_merge(request()->all(), ['status_id' => $statusIds['Disponible'] ?? ''])) }}"
       class="corp-tab {{ request('status_id') == ($statusIds['Disponible'] ?? '') ? 'active' : '' }}">
        <i class="fas fa-check-circle"></i> Disponibles <span class="tab-count">{{ $stats['disponibles'] }}</span>
    </a>
    <a href="{{ route('tech.reports.index', array_merge(request()->all(), ['status_id' => $statusIds['Baja'] ?? ''])) }}"
       class="corp-tab {{ request('status_id') == ($statusIds['Baja'] ?? '') ? 'active' : '' }}">
        <i class="fas fa-ban"></i> Baja <span class="tab-count">{{ $stats['baja'] }}</span>
    </a>
</div>

{{-- Filtros --}}
<div class="corp-filter-card">
    <form method="GET" class="d-flex flex-wrap align-items-center" style="gap:8px;">
        <input type="text" name="q" value="{{ request('q') }}"
               class="form-control form-control-sm" placeholder="Código, marca, modelo, serial..."
               style="min-width:220px;">
        <select name="type_id" class="form-control form-control-sm" style="max-width:160px;">
            <option value="">Todos los tipos</option>
            @foreach($types as $t)
                <option value="{{ $t->id }}" {{ request('type_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
            @endforeach
        </select>
        @if(($subcategories ?? collect())->count())
            <select name="subcategory" class="form-control form-control-sm" style="max-width:160px;">
                <option value="">Todas las subcategorías</option>
                @foreach($subcategories as $sub)
                    <option value="{{ $sub }}" {{ request('subcategory') === $sub ? 'selected' : '' }}>{{ $sub }}</option>
                @endforeach
            </select>
        @endif
        <select name="status_id" class="form-control form-control-sm" style="max-width:150px;">
            <option value="">Todos los estados</option>
            @foreach($statuses as $s)
                <option value="{{ $s->id }}" {{ request('status_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
            @endforeach
        </select>
        <select name="branch_id" class="form-control form-control-sm" style="max-width:160px;">
            <option value="">Todas las sucursales</option>
            @foreach($branches as $b)
                <option value="{{ $b->id }}" {{ request('branch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
            @endforeach
        </select>
        <select name="property_type" class="form-control form-control-sm" style="max-width:130px;">
            <option value="">Toda propiedad</option>
            @foreach(['PROPIO','LEASING','ALQUILADO','OTRO'] as $pt)
                <option value="{{ $pt }}" {{ request('property_type') === $pt ? 'selected' : '' }}>{{ ucfirst(strtolower($pt)) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-filter"></i> Filtrar
        </button>
        @if(request()->hasAny(['q','type_id','subcategory','status_id','branch_id','property_type']))
            <a href="{{ route('tech.reports.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                <i class="fas fa-times"></i> Limpiar
            </a>
        @endif
    </form>
</div>

{{-- Tabla --}}
<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-chart-bar" style="color:var(--corp-primary);"></i>
            Inventario TI — {{ $assets->total() }} activo(s)
        </span>
        <div class="d-flex" style="gap:6px;">
            <a href="{{ route('tech.reports.export', request()->all()) }}" class="btn-corp btn-corp-outline btn-corp-sm">
                <i class="fas fa-file-csv"></i> CSV
            </a>
            <a href="{{ route('tech.reports.niif-export', request()->all()) }}" class="btn-corp btn-corp-success btn-corp-sm"
               title="Valor compra, depreciación, valor en libros, cuenta PUC">
                <i class="fas fa-calculator"></i> NIIF
            </a>
            <a href="{{ route('reports.collaborators.export') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                <i class="fas fa-users"></i> Colaboradores
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="corp-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Tipo</th>
                    <th>Subcategoría</th>
                    <th>Marca / Modelo</th>
                    <th>Serial</th>
                    <th>Estado</th>
                    <th>Sucursal</th>
                    <th>Propiedad</th>
                    <th>Ingreso</th>
                    <th class="text-center" style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($assets as $asset)
                <tr>
                    <td class="td-code">{{ $asset->internal_code }}</td>
                    <td style="font-size:.82rem;">{{ $asset->type?->name ?? '—' }}</td>
                    <td>
                        @if($asset->type?->subcategory)
                            <span class="bs bs-gray">{{ $asset->type->subcategory }}</span>
                        @else
                            <span style="color:var(--corp-muted-light);">—</span>
                        @endif
                    </td>
                    <td style="font-size:.82rem;">{{ $asset->brand }} {{ $asset->model }}</td>
                    <td><code style="font-size:.75rem;">{{ $asset->serial ?? '—' }}</code></td>
                    <td>
                        @if($asset->status)
                            <span class="badge badge-pill" style="background:{{ $asset->status->color ?? '#6c757d' }};color:#fff;font-size:.68rem;">
                                {{ $asset->status->name }}
                            </span>
                        @else
                            <span style="color:var(--corp-muted-light);">—</span>
                        @endif
                    </td>
                    <td style="font-size:.82rem;">{{ $asset->branch?->name ?? '—' }}</td>
                    <td>
                        <span class="bs {{ $asset->property_type === 'PROPIO' ? 'bs-success' : 'bs-info' }}">
                            {{ $asset->property_type ?? '—' }}
                        </span>
                    </td>
                    <td style="font-size:.78rem;color:var(--corp-muted);">{{ $asset->created_at?->format('d/m/Y') }}</td>
                    <td class="text-center">
                        <a href="{{ route('tech.assets.show', $asset) }}" class="btn-corp-icon" title="Ver detalle">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10">
                        <div class="corp-empty">
                            <i class="fas fa-inbox"></i>
                            <h6>Sin resultados</h6>
                            <p>No se encontraron activos TI con los filtros aplicados.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($assets->hasPages())
    <div class="corp-card-footer">
        {{ $assets->withQueryString()->links() }}
    </div>
    @endif
</div>
@stop
