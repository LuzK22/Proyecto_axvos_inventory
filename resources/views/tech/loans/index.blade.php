@extends('adminlte::page')
@php
    $filterConfig = [
        'activo'   => ['label'=>'Activos',   'icon'=>'handshake',           'bs'=>'bs-success'],
        'vencido'  => ['label'=>'Vencidos',   'icon'=>'exclamation-triangle', 'bs'=>'bs-danger'],
        'devuelto' => ['label'=>'Devueltos',  'icon'=>'history',              'bs'=>'bs-gray'],
        'all'      => ['label'=>'Todos',      'icon'=>'list',                 'bs'=>'bs-primary'],
    ];
    $current = $filterConfig[$filter] ?? $filterConfig['activo'];
@endphp
@section('title', 'Préstamos TI')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('tech.loans.hub') }}">Préstamos TI</a></li>
        <li class="active">{{ $current['label'] }}</li>
    </ul>
    <div class="d-flex" style="gap:6px;">
        <a href="#" class="btn-corp btn-corp-outline btn-corp-sm" data-toggle="modal" data-target="#modalExportLoans">
            <i class="fas fa-file-csv"></i> Exportar
        </a>
        @can('tech.assets.assign')
            <a href="{{ route('tech.loans.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
                <i class="fas fa-plus"></i> Nuevo Préstamo
            </a>
        @endcan
    </div>
</div>
@stop

@section('content')
@include('partials._alerts')

{{-- Tabs --}}
<div class="corp-tabs">
    @foreach($filterConfig as $fKey => $fCfg)
    @php
        $count = match($fKey) {
            'activo'   => $activoCount,
            'vencido'  => $vencidoCount,
            'devuelto' => $devueltoCount,
            default    => $activoCount + $vencidoCount + $devueltoCount,
        };
    @endphp
    <a href="{{ route('tech.loans.index', array_merge(request()->except('filter'), ['filter'=>$fKey])) }}"
       class="corp-tab {{ $filter === $fKey ? 'active' : '' }}">
        <i class="fas fa-{{ $fCfg['icon'] }}"></i>
        {{ $fCfg['label'] }}
        <span class="tab-count">{{ $count }}</span>
    </a>
    @endforeach
</div>

{{-- Filtros --}}
<form method="GET">
<input type="hidden" name="filter" value="{{ $filter }}">
<div class="corp-filter-card">
    <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
        <input type="text" name="collaborator" value="{{ request('collaborator') }}"
               class="form-control form-control-sm" placeholder="Colaborador / Cédula" style="max-width:220px;">
        <select name="branch_id" class="form-control form-control-sm" style="max-width:180px;">
            <option value="">Todas las sucursales</option>
            @foreach($branches as $b)
                <option value="{{ $b->id }}" {{ request('branch_id')==$b->id?'selected':'' }}>{{ $b->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-filter"></i> Filtrar
        </button>
        @if(request()->hasAny(['collaborator','branch_id']))
            <a href="{{ route('tech.loans.index', ['filter'=>$filter]) }}" class="btn-corp btn-corp-outline btn-corp-sm">
                <i class="fas fa-times"></i> Limpiar
            </a>
        @endif
        <div class="ml-auto">
            <button type="button" id="btn-toggle-det" class="btn-corp btn-corp-outline btn-corp-sm" onclick="toggleDet()">
                <i class="fas fa-table"></i> <span id="lbl-det">Ver detalles</span>
            </button>
        </div>
    </div>
</div>
</form>

{{-- Tabla --}}
<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-{{ $current['icon'] }}"></i> Préstamos — {{ $current['label'] }}
        </span>
        <span class="bs {{ $current['bs'] }}">{{ $loans->total() }}</span>
    </div>

    <div class="table-responsive">
        <table class="corp-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Activo</th>
                    <th class="col-det">Marca / Modelo</th>
                    <th class="col-det">Serial</th>
                    <th>Colaborador</th>
                    <th>Sucursal</th>
                    <th>Inicio</th>
                    <th>Vence</th>
                    <th>Estado</th>
                    <th>Registrado por</th>
                    <th class="text-right" style="width:90px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($loans as $loan)
                @php
                    $bsLoan = match($loan->status) { 'activo'=>'bs-success', 'vencido'=>'bs-danger', default=>'bs-gray' };
                @endphp
                <tr>
                    <td style="font-size:.75rem;color:var(--corp-muted);">{{ $loan->id }}</td>
                    <td>
                        <code style="font-size:.78rem;font-weight:700;color:var(--corp-primary);">{{ $loan->asset?->internal_code }}</code>
                        <small class="d-block" style="color:var(--corp-muted);">{{ $loan->asset?->type?->name }}</small>
                    </td>
                    <td class="col-det">
                        <span style="font-size:.8rem;font-weight:600;">{{ $loan->asset?->brand ?? '—' }}</span>
                        <small class="d-block" style="color:var(--corp-muted);">{{ $loan->asset?->model ?? '' }}</small>
                    </td>
                    <td class="col-det"><code style="font-size:.75rem;">{{ $loan->asset?->serial ?? '—' }}</code></td>
                    <td>
                        <span style="font-size:.82rem;font-weight:600;">{{ $loan->collaborator?->full_name }}</span>
                        <small class="d-block" style="color:var(--corp-muted);">{{ $loan->collaborator?->document }}</small>
                    </td>
                    <td>{{ $loan->collaborator?->branch?->name ?? '—' }}</td>
                    <td>{{ $loan->start_date?->format('d/m/Y') }}</td>
                    <td>
                        <span class="{{ $loan->status==='vencido'?'fw-700':''}}" style="{{ $loan->status==='vencido'?'color:#dc2626;':'' }}">
                            {{ $loan->end_date?->format('d/m/Y') }}
                        </span>
                        @if($loan->status === 'activo')
                            <small class="d-block" style="color:var(--corp-muted);">{{ $loan->daysRemaining() }}d restantes</small>
                        @elseif($loan->status === 'vencido')
                            <small class="d-block" style="color:#dc2626;">Vencido</small>
                        @endif
                    </td>
                    <td><span class="bs {{ $bsLoan }}">{{ ucfirst($loan->status) }}</span></td>
                    <td style="font-size:.78rem;color:var(--corp-muted);">{{ $loan->creator?->name ?? '—' }}</td>
                    <td class="text-right">
                        <a href="{{ route('tech.loans.show', $loan) }}" class="btn-corp-icon" title="Ver detalle">
                            <i class="fas fa-eye"></i>
                        </a>
                        @if($loan->status !== 'devuelto')
                            <a href="{{ route('tech.loans.return', $loan) }}" class="btn-corp-icon ml-1" title="Devolver">
                                <i class="fas fa-undo"></i>
                            </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11">
                        <div class="corp-empty">
                            <i class="fas fa-handshake"></i>
                            <h6>Sin préstamos</h6>
                            <p>No hay préstamos en la categoría seleccionada.</p>
                            @can('tech.assets.assign')
                                <a href="{{ route('tech.loans.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
                                    <i class="fas fa-plus"></i> Registrar préstamo
                                </a>
                            @endcan
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
            @include('partials._skeleton-table', ['cols' => 7, 'rows' => 8])
        </table>
    </div>

    @if($loans->hasPages())
    <div class="corp-card-footer d-flex justify-content-between align-items-center">
        <span>Mostrando {{ $loans->firstItem() }}–{{ $loans->lastItem() }} de {{ $loans->total() }}</span>
        {{ $loans->withQueryString()->links() }}
    </div>
    @endif
</div>

{{-- Modal exportar --}}
<div class="modal fade" id="modalExportLoans" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-file-csv mr-1 text-success"></i> Exportar Préstamos</h6>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-3">
                <div class="list-group list-group-flush">
                    <a href="{{ route('tech.loans.export', ['filter'=>'activo']) }}"   class="list-group-item list-group-item-action py-2 px-3"><i class="fas fa-handshake mr-2"></i>Activos <span class="badge badge-light float-right">{{ $activoCount }}</span></a>
                    <a href="{{ route('tech.loans.export', ['filter'=>'vencido']) }}"  class="list-group-item list-group-item-action py-2 px-3"><i class="fas fa-exclamation-triangle mr-2"></i>Vencidos <span class="badge badge-light float-right">{{ $vencidoCount }}</span></a>
                    <a href="{{ route('tech.loans.export', ['filter'=>'devuelto']) }}" class="list-group-item list-group-item-action py-2 px-3"><i class="fas fa-undo mr-2"></i>Devueltos <span class="badge badge-light float-right">{{ $devueltoCount }}</span></a>
                    <a href="{{ route('tech.loans.export') }}"                          class="list-group-item list-group-item-action py-2 px-3"><i class="fas fa-list mr-2"></i>Todos <span class="badge badge-light float-right">{{ $activoCount + $vencidoCount + $devueltoCount }}</span></a>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
(function () {
    var LS_KEY = 'axvos_det_ti_loans';
    var shown  = localStorage.getItem(LS_KEY) === '1';
    function applyDet() {
        document.querySelectorAll('.col-det').forEach(el => el.style.display = shown ? '' : 'none');
        var lbl = document.getElementById('lbl-det');
        if (lbl) lbl.textContent = shown ? 'Ocultar detalles' : 'Ver detalles';
    }
    window.toggleDet = function () {
        shown = !shown;
        localStorage.setItem(LS_KEY, shown ? '1' : '0');
        applyDet();
    };
    document.addEventListener('DOMContentLoaded', applyDet);

    // Skeleton on filter / pagination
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
