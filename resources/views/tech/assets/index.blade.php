@extends('adminlte::page')

@section('title', 'Activos TI')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('tech.assets.hub') }}">Activos TI</a></li>
        <li class="active">Listado</li>
    </ul>
    @can('tech.assets.create')
        <a href="{{ route('tech.assets.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-plus"></i> Nuevo Activo TI
        </a>
    @endcan
</div>
@stop

@section('content')
@include('partials._alerts')

{{-- Filtros --}}
<form method="GET" action="{{ route('tech.assets.index') }}">
<div class="corp-filter-card">
    <div class="row align-items-end" style="gap-y:.5rem;">
        <div class="col-md-4 col-sm-12 mb-2 mb-md-0">
            <input type="text" name="q" class="form-control form-control-sm"
                   value="{{ request('q') }}"
                   placeholder="Código, serial, marca o modelo...">
        </div>
        <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
            <select name="status" class="form-control form-control-sm">
                <option value="">Todos los estados</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->name }}" {{ request('status') === $st->name ? 'selected' : '' }}>{{ $st->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
            <select name="branch" class="form-control form-control-sm">
                <option value="">Todas las sucursales</option>
                @foreach($branches ?? [] as $branch)
                    <option value="{{ $branch->id }}" {{ request('branch') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
            <select name="subcategory" class="form-control form-control-sm">
                <option value="">Todas las subcategorías</option>
                @foreach(($subcategories ?? collect()) as $sub)
                    <option value="{{ $sub }}" {{ request('subcategory') === $sub ? 'selected' : '' }}>{{ $sub }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 col-sm-6 mb-2 mb-md-0 d-flex" style="gap:6px;">
            <button type="submit" class="btn-corp btn-corp-primary btn-corp-sm flex-fill">
                <i class="fas fa-search"></i> Buscar
            </button>
            @if(request()->hasAny(['q','status','branch','subcategory']))
                <a href="{{ route('tech.assets.index') }}" class="btn-corp btn-corp-outline btn-corp-sm" title="Limpiar filtros">
                    <i class="fas fa-times"></i>
                </a>
            @endif
        </div>
    </div>
</div>
</form>

{{-- Tabla --}}
<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-laptop"></i> Activos TI
            <span class="bs bs-gray ml-1">{{ $assets->total() }}</span>
        </span>
        <a href="{{ route('tech.assets.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>

    <div class="table-responsive">
        <table class="corp-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Tipo / Subcategoría</th>
                    <th>Marca / Modelo</th>
                    <th>Serial</th>
                    <th>Propiedad</th>
                    <th>Sucursal</th>
                    <th>Estado</th>
                    <th class="text-right" style="width:90px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assets as $asset)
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
                            <a href="{{ route('tech.assets.show', $asset) }}" style="color:var(--corp-primary);text-decoration:none;">
                                {{ $asset->internal_code }}
                            </a>
                        </td>
                        <td>
                            <span style="font-size:.82rem;color:var(--corp-text);">{{ $asset->type->name ?? '-' }}</span>
                            @if($asset->type?->subcategory)
                                <br><span class="bs bs-gray" style="margin-top:2px;">{{ $asset->type->subcategory }}</span>
                            @endif
                        </td>
                        <td>
                            <span style="font-weight:600;font-size:.82rem;">{{ $asset->brand }}</span>
                            <br><small style="color:var(--corp-muted);">{{ $asset->model }}</small>
                        </td>
                        <td><code style="font-size:.75rem;">{{ $asset->serial ?: '—' }}</code></td>
                        <td><span class="bs bs-gray">{{ $asset->property_type }}</span></td>
                        <td>{{ $asset->branch->name ?? '—' }}</td>
                        <td><span class="bs {{ $bsStatus }}">{{ $asset->status?->name ?? 'N/A' }}</span></td>
                        <td class="text-right">
                            <a href="{{ route('tech.assets.show', $asset) }}" class="btn-corp-icon" title="Ver detalle">
                                <i class="fas fa-eye"></i>
                            </a>
                            @can('tech.assets.edit')
                                <a href="{{ route('tech.assets.edit', $asset) }}" class="btn-corp-icon ml-1" title="Editar">
                                    <i class="fas fa-pen"></i>
                                </a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="corp-empty">
                                <i class="fas fa-laptop"></i>
                                <h6>Sin activos TI</h6>
                                <p>No hay activos que coincidan con los filtros aplicados.</p>
                                @can('tech.assets.create')
                                    <a href="{{ route('tech.assets.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
                                        <i class="fas fa-plus"></i> Registrar primer activo
                                    </a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @include('partials._skeleton-table', ['cols' => 8, 'rows' => 8])
        </table>
    </div>

    @if($assets->hasPages())
    <div class="corp-card-footer d-flex justify-content-between align-items-center">
        <span>Mostrando {{ $assets->firstItem() }}–{{ $assets->lastItem() }} de {{ $assets->total() }} activos</span>
        {{ $assets->withQueryString()->links() }}
    </div>
    @endif
</div>
@stop

@section('js')
<script>
(function () {
    var tbody  = document.querySelector('tbody:not(#ax-skeleton-body)');
    var skBody = document.getElementById('ax-skeleton-body');
    function showSkeleton() {
        if (tbody)  tbody.classList.add('ax-table-loading');
        if (skBody) skBody.style.display = '';
    }
    document.querySelector('form[method="GET"]')?.addEventListener('submit', showSkeleton);
    document.querySelectorAll('.pagination a').forEach(function (a) {
        a.addEventListener('click', showSkeleton);
    });
})();
</script>
@stop
