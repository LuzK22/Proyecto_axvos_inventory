@extends('adminlte::page')
@section('title', 'Asignaciones - Otros Activos')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('assets.hub') }}">Otros Activos</a></li>
        <li class="active">Asignaciones</li>
    </ul>
    <div class="d-flex" style="gap:6px;">
        <a href="{{ route('assets.assignments.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
        @can('assets.assign')
        <a href="{{ route('assets.assignments.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-plus"></i> Nueva Asignación
        </a>
        @endcan
    </div>
</div>
@stop

@section('content')
@include('partials._alerts')

{{-- Filtros --}}
<div class="corp-filter-card">
    <form id="filterForm" method="GET">
        <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
            <select name="view" class="form-control form-control-sm auto-submit" style="max-width:160px;">
                <option value="grouped" {{ $view === 'grouped' ? 'selected' : '' }}>Vista agrupada</option>
                <option value="detail" {{ $view === 'detail' ? 'selected' : '' }}>Vista detalle</option>
            </select>
            <select name="group_by" class="form-control form-control-sm auto-submit" style="max-width:180px;"
                    {{ $view !== 'grouped' ? 'disabled' : '' }}>
                <option value="area" {{ $groupBy === 'area' ? 'selected' : '' }}>Agrupar por Área/Pool</option>
                <option value="collaborator" {{ $groupBy === 'collaborator' ? 'selected' : '' }}>Por Colaborador</option>
                <option value="jefe" {{ $groupBy === 'jefe' ? 'selected' : '' }}>Por Jefe</option>
            </select>
            <select name="status" class="form-control form-control-sm auto-submit" style="max-width:150px;">
                <option value="">Todos los estados</option>
                <option value="activa" {{ request('status') === 'activa' ? 'selected' : '' }}>Activa</option>
                <option value="devuelta" {{ request('status') === 'devuelta' ? 'selected' : '' }}>Devuelta</option>
            </select>
            <select name="branch_id" class="form-control form-control-sm auto-submit" style="max-width:160px;">
                <option value="">Todas las sucursales</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ request('branch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>
            <div class="input-group input-group-sm" style="max-width:260px;">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                </div>
                <input type="text" name="search" id="searchInput" class="form-control border-left-0"
                       placeholder="Colaborador o área..." value="{{ request('search') }}">
            </div>
        </div>
    </form>
</div>

{{-- Tabla --}}
<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-boxes" style="color:#7c3aed;"></i>
            Asignaciones — Otros Activos
        </span>
        <span class="bs bs-gray">
            @if($view === 'grouped')
                {{ $groupedRows->count() }} grupo(s)
            @else
                {{ $assignments->total() }} asignación(es)
            @endif
        </span>
    </div>

    <div class="table-responsive">
        @if($view === 'grouped')
            @if($groupedRows->isEmpty())
                <div class="corp-empty">
                    <i class="fas fa-layer-group"></i>
                    <h6>Sin datos</h6>
                    <p>No hay datos para la agrupación seleccionada.</p>
                </div>
            @else
                <table class="corp-table">
                    <thead>
                        <tr>
                            <th>Grupo</th>
                            <th>Tipo</th>
                            <th>Sucursal</th>
                            <th>Asignaciones</th>
                            <th>Activos activos</th>
                            <th>Códigos (muestra)</th>
                            <th>Última</th>
                            <th class="text-center">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($groupedRows as $row)
                        <tr>
                            <td style="font-weight:600;font-size:.85rem;">{{ $row['name'] }}</td>
                            <td><span class="bs bs-gray">{{ $row['destination_label'] }}</span></td>
                            <td style="font-size:.82rem;">{{ $row['branch'] }}</td>
                            <td><span class="bs bs-primary">{{ $row['assignments_count'] }}</span></td>
                            <td><span class="bs bs-success">{{ $row['assets_count'] }}</span></td>
                            <td style="font-size:.78rem;color:var(--corp-muted);">{{ $row['sample_codes']->implode(', ') ?: '—' }}</td>
                            <td style="font-size:.78rem;color:var(--corp-muted);">
                                {{ optional($row['latest_assignment']->assignment_date)->format('d/m/Y') ?? '—' }}<br>
                                <small>#{{ $row['latest_assignment']->id }}</small>
                            </td>
                            <td class="text-center" style="white-space:nowrap;">
                                @if(in_array($groupBy, ['collaborator', 'jefe']))
                                    <a href="{{ route('assets.expediente.collaborator', $row['key']) }}"
                                       class="btn-corp-icon" title="Ver activos del destinatario">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                @else
                                    <a href="{{ route('assets.expediente.area', $row['key']) }}"
                                       class="btn-corp-icon" title="Ver activos del área">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                @endif
                                @can('assets.assign')
                                @if(in_array($groupBy, ['collaborator', 'jefe']))
                                    <a href="{{ route('assets.assignments.create', ['collaborator_id' => $row['key'], 'destination' => $groupBy]) }}"
                                       class="btn-corp-icon ml-1" title="Nueva asignación"
                                       style="color:#16a34a !important;border-color:#16a34a !important;">
                                        <i class="fas fa-plus"></i>
                                    </a>
                                @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        @else
            @if($assignments->isEmpty())
                <div class="corp-empty">
                    <i class="fas fa-boxes"></i>
                    <h6>Sin asignaciones</h6>
                    <p>No se encontraron asignaciones con los filtros aplicados.</p>
                </div>
            @else
                <table class="corp-table">
                    <thead>
                        <tr>
                            <th>Destinatario</th>
                            <th>Tipo destino</th>
                            <th>Activos</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                            <th class="text-center" style="width:80px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($assignments as $a)
                        <tr>
                            <td>
                                @if($a->destination_type === 'collaborator' || $a->destination_type === 'jefe')
                                    <i class="fas {{ $a->destination_type === 'jefe' ? 'fa-user-tie' : 'fa-user' }} mr-1" style="color:var(--corp-primary);font-size:.8rem;"></i>
                                    <a href="{{ route('assets.assignments.show', $a) }}" style="font-weight:600;color:var(--corp-text);text-decoration:none;">
                                        {{ $a->collaborator->full_name ?? '—' }}
                                    </a>
                                    <small class="d-block" style="color:var(--corp-muted);">{{ $a->collaborator->branch?->name ?? '—' }}</small>
                                @else
                                    <i class="fas fa-map-marker-alt mr-1" style="color:#7c3aed;font-size:.8rem;"></i>
                                    <a href="{{ route('assets.assignments.show', $a) }}" style="font-weight:600;color:var(--corp-text);text-decoration:none;">
                                        {{ $a->area->name ?? '—' }}
                                    </a>
                                    <small class="d-block" style="color:var(--corp-muted);">{{ $a->area?->branch?->name ?? '—' }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="bs bs-gray">{{ \App\Models\Assignment::destinationLabel($a->destination_type ?? 'collaborator') }}</span>
                            </td>
                            <td>
                                <span class="bs bs-primary">{{ $a->assignmentAssets->whereNull('returned_at')->count() }} activo(s)</span>
                            </td>
                            <td style="font-size:.78rem;color:var(--corp-muted);">{{ $a->assignment_date?->format('d/m/Y') }}</td>
                            <td>
                                <span class="bs {{ $a->status === 'activa' ? 'bs-success' : 'bs-gray' }}">{{ ucfirst($a->status) }}</span>
                            </td>
                            <td class="text-center">
                                @if(in_array($a->destination_type, ['collaborator', 'jefe']) && $a->collaborator_id)
                                    <a href="{{ route('assets.expediente.collaborator', $a->collaborator_id) }}"
                                       class="btn-corp-icon" title="Ver activos">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                @elseif(in_array($a->destination_type, ['area', 'pool']) && $a->area_id)
                                    <a href="{{ route('assets.expediente.area', $a->area_id) }}"
                                       class="btn-corp-icon" title="Ver activos del área">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                @else
                                    <a href="{{ route('assets.assignments.show', $a) }}"
                                       class="btn-corp-icon" title="Ver asignación">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    @include('partials._skeleton-table', ['cols' => 6, 'rows' => 8, 'skId' => 'ax-skeleton-detail'])
                </table>
            @endif
        @endif
    </div>

    @if($view === 'detail' && $assignments->hasPages())
        <div class="corp-card-footer">{{ $assignments->withQueryString()->links() }}</div>
    @endif
</div>
@stop

@section('js')
<script>
// Skeleton on filter / pagination
(function () {
    var tbody  = document.querySelector('tbody:not(#ax-skeleton-detail)');
    var skBody = document.getElementById('ax-skeleton-detail');
    window._axSkOtroAssign = function () {
        if (tbody)  tbody.classList.add('ax-table-loading');
        if (skBody) skBody.style.display = '';
    };
    document.querySelectorAll('.pagination a').forEach(function (a) {
        a.addEventListener('click', window._axSkOtroAssign);
    });
})();

let _t;
document.getElementById('searchInput')?.addEventListener('input', function() {
    clearTimeout(_t);
    _t = setTimeout(() => { window._axSkOtroAssign?.(); document.getElementById('filterForm').submit(); }, 400);
});
document.querySelectorAll('.auto-submit').forEach(el => {
    el.addEventListener('change', () => { window._axSkOtroAssign?.(); document.getElementById('filterForm').submit(); });
});
</script>
@stop
