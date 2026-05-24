@extends('adminlte::page')

@section('title', 'Colaboradores')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li class="active">Colaboradores</li>
    </ul>
    @can('collaborators.create')
        <a href="{{ route('collaborators.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-user-plus"></i> Nuevo Colaborador
        </a>
    @endcan
</div>
@stop

@section('content')
@include('partials._alerts')

{{-- Filtros --}}
<div class="corp-filter-card">
    <form id="filterForm" method="GET">
        <div class="d-flex flex-wrap align-items-center" style="gap:8px;">

            <div class="input-group input-group-sm" style="max-width:260px;">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-white border-right-0">
                        <i class="fas fa-search text-muted" id="searchSpinner"></i>
                    </span>
                </div>
                <input type="text" id="searchInput" name="search"
                       class="form-control border-left-0"
                       placeholder="Nombre, cédula, correo o área..."
                       value="{{ request('search') }}"
                       autocomplete="off">
            </div>

            <select name="modalidad" id="filterModalidad" class="form-control form-control-sm" style="max-width:160px;">
                <option value="">Todas las modalidades</option>
                <option value="presencial" {{ request('modalidad') === 'presencial' ? 'selected' : '' }}>Presencial</option>
                <option value="remoto"     {{ request('modalidad') === 'remoto'     ? 'selected' : '' }}>Remoto</option>
                <option value="hibrido"    {{ request('modalidad') === 'hibrido'    ? 'selected' : '' }}>Híbrido</option>
            </select>

            <select name="branch_id" id="filterBranch" class="form-control form-control-sm" style="max-width:180px;">
                <option value="">Todas las sucursales</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ request('branch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>

            <div class="d-flex" style="gap:4px;">
                <button type="button" onclick="setActiveFilter('1')"
                        class="btn-corp btn-corp-sm {{ $activeFilter === '1' ? 'btn-corp-success' : 'btn-corp-outline' }}">
                    <i class="fas fa-check-circle"></i> Activos
                </button>
                <button type="button" onclick="setActiveFilter('0')"
                        class="btn-corp btn-corp-sm {{ $activeFilter === '0' ? 'btn-corp-danger' : 'btn-corp-outline' }}">
                    <i class="fas fa-ban"></i> Inactivos
                </button>
                <button type="button" onclick="setActiveFilter('all')"
                        class="btn-corp btn-corp-sm {{ $activeFilter === 'all' ? 'btn-corp-primary' : 'btn-corp-outline' }}">
                    Todos
                </button>
            </div>

            <input type="hidden" name="active" id="activeInput" value="{{ $activeFilter }}">

            @if(request()->hasAny(['search','modalidad','branch_id']))
                <a href="{{ route('collaborators.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                    <i class="fas fa-times"></i> Limpiar
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Tabla --}}
<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-users"></i> Colaboradores
        </span>
        <span class="bs bs-gray">{{ $collaborators->total() }} resultado(s)</span>
    </div>

    @if($collaborators->isEmpty())
        <div class="corp-empty">
            <i class="fas fa-user-slash"></i>
            <h6>Sin colaboradores</h6>
            <p>No se encontraron colaboradores con los filtros aplicados.</p>
            @if(request()->hasAny(['search','modalidad','branch_id']))
                <a href="{{ route('collaborators.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                    <i class="fas fa-times"></i> Limpiar filtros
                </a>
            @endif
        </div>
    @else
    <div class="table-responsive">
        <table class="corp-table">
            <thead>
                <tr>
                    <th style="width:44px;"></th>
                    <th>Colaborador</th>
                    <th>Cédula</th>
                    <th>Cargo / Área</th>
                    <th>Sucursal</th>
                    <th>Modalidad</th>
                    <th class="text-center" title="Activos TI asignados"><i class="fas fa-laptop"></i></th>
                    <th class="text-right" style="width:100px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($collaborators as $c)
                @php
                    $words    = array_filter(explode(' ', $c->full_name));
                    $initials = strtoupper(implode('', array_map(fn($w) => $w[0], array_slice(array_values($words), 0, 2))));
                    $palette  = ['#0f4c81','#1d4ed8','#16a34a','#d97706','#7c3aed','#0891b2','#dc2626'];
                    $bgColor  = $palette[abs(crc32($c->document)) % count($palette)];
                    $mod      = $c->modalidad_trabajo ?? 'presencial';
                    $modLabel = match($mod) { 'remoto'=>'Remoto', 'hibrido'=>'Híbrido', default=>'Presencial' };
                    $modBs    = match($mod) { 'remoto'=>'bs-info', 'hibrido'=>'bs-warning', default=>'bs-success' };
                @endphp
                <tr style="{{ !$c->active ? 'opacity:.65;' : '' }}">
                    <td>
                        <div class="corp-avatar" style="background:{{ $bgColor }};border-color:{{ $bgColor }}20;">
                            {{ $initials }}
                        </div>
                    </td>
                    <td>
                        <a href="{{ route('collaborators.show', $c) }}"
                           style="font-weight:600;font-size:.85rem;color:var(--corp-text);text-decoration:none;">
                            {{ $c->full_name }}
                        </a>
                        @if(!$c->active)
                            <span class="bs bs-gray ml-1" style="font-size:.62rem;">inactivo</span>
                        @endif
                        @if($c->email)
                            <br><small style="color:var(--corp-muted);">{{ $c->email }}</small>
                        @endif
                    </td>
                    <td>
                        <code style="font-size:.8rem;">{{ $c->document }}</code>
                    </td>
                    <td>
                        <span style="font-size:.82rem;">{{ $c->position ?? '—' }}</span>
                        @if($c->area)
                            <br><small style="color:var(--corp-muted);">{{ $c->area }}</small>
                        @endif
                    </td>
                    <td>{{ $c->branch?->name ?? '—' }}</td>
                    <td><span class="bs {{ $modBs }}">{{ $modLabel }}</span></td>
                    <td class="text-center">
                        @if(($c->active_assignments_count ?? 0) > 0)
                            <span class="bs bs-primary">{{ $c->active_assignments_count }}</span>
                        @else
                            <span style="color:var(--corp-muted-light);">—</span>
                        @endif
                    </td>
                    <td class="text-right">
                        <a href="{{ route('collaborators.show', $c) }}" class="btn-corp-icon" title="Ver expediente">
                            <i class="fas fa-id-card"></i>
                        </a>
                        @can('collaborators.edit')
                            <a href="{{ route('collaborators.edit', $c) }}" class="btn-corp-icon ml-1" title="Editar">
                                <i class="fas fa-pen"></i>
                            </a>
                        @endcan
                    </td>
                </tr>
                @endforeach
            </tbody>
            @include('partials._skeleton-table', ['cols' => 7, 'rows' => 8])
        </table>
    </div>
    @endif

    @if($collaborators->hasPages())
    <div class="corp-card-footer d-flex justify-content-between align-items-center">
        <span>Mostrando {{ $collaborators->firstItem() }}–{{ $collaborators->lastItem() }} de {{ $collaborators->total() }}</span>
        {{ $collaborators->withQueryString()->links() }}
    </div>
    @endif
</div>
@stop

@section('js')
<script>
let _searchTimer;
const searchInput = document.getElementById('searchInput');
const filterForm  = document.getElementById('filterForm');

(function () {
    var tbody  = document.querySelector('tbody:not(#ax-skeleton-body)');
    var skBody = document.getElementById('ax-skeleton-body');
    window._axShowSkeleton = function () {
        if (tbody)  tbody.classList.add('ax-table-loading');
        if (skBody) skBody.style.display = '';
    };
    document.querySelectorAll('.pagination a').forEach(function (a) {
        a.addEventListener('click', window._axShowSkeleton);
    });
})();

searchInput?.addEventListener('input', function () {
    document.getElementById('searchSpinner').className = 'fas fa-spinner fa-spin text-primary';
    clearTimeout(_searchTimer);
    _searchTimer = setTimeout(() => { window._axShowSkeleton?.(); filterForm.submit(); }, 400);
});

['filterModalidad', 'filterBranch'].forEach(id => {
    document.getElementById(id)?.addEventListener('change', () => { window._axShowSkeleton?.(); filterForm.submit(); });
});

function setActiveFilter(val) {
    document.getElementById('activeInput').value = val;
    window._axShowSkeleton?.();
    filterForm.submit();
}

setTimeout(() => document.querySelectorAll('.alert.show').forEach(el => el.classList.remove('show')), 4000);
</script>
@stop
