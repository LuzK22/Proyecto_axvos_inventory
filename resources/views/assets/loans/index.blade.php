@extends('adminlte::page')
@php
    $filterConfig = [
        'activo'   => ['label'=>'Activos',    'icon'=>'handshake',            'bs'=>'bs-success'],
        'vencido'  => ['label'=>'Vencidos',   'icon'=>'exclamation-triangle', 'bs'=>'bs-danger'],
        'devuelto' => ['label'=>'Devueltos',  'icon'=>'history',              'bs'=>'bs-gray'],
        'all'      => ['label'=>'Todos',      'icon'=>'list',                 'bs'=>'bs-primary'],
    ];
    $current = $filterConfig[$filter] ?? $filterConfig['activo'];
@endphp
@section('title', 'Préstamos — Otros Activos')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('assets.hub') }}">Otros Activos</a></li>
        <li class="active">Préstamos</li>
    </ul>
    <div class="d-flex" style="gap:6px;">
        <a href="{{ route('assets.loans.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
            <i class="fas fa-arrow-left"></i> Hub
        </a>
        <a href="#" class="btn-corp btn-corp-success btn-corp-sm" data-toggle="modal" data-target="#modalExportLoans">
            <i class="fas fa-file-csv"></i> Exportar
        </a>
        @can('assets.assign')
        <a href="{{ route('assets.loans.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-plus"></i> Nuevo Préstamo
        </a>
        @endcan
    </div>
</div>
@stop

@section('content')
@include('partials._alerts')

{{-- Tabs de navegación --}}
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
    <a href="{{ route('assets.loans.index', array_merge(request()->except('filter'), ['filter'=>$fKey])) }}"
       class="corp-tab {{ $filter === $fKey ? 'active' : '' }}">
        <i class="fas fa-{{ $fCfg['icon'] }}"></i>
        {{ $fCfg['label'] }}
        <span class="tab-count">{{ $count }}</span>
    </a>
    @endforeach
</div>

{{-- Filtros adicionales --}}
<div class="corp-filter-card">
    <form method="GET" class="d-flex flex-wrap align-items-center" style="gap:8px;">
        <input type="hidden" name="filter" value="{{ $filter }}">
        <input type="text" name="collaborator" value="{{ request('collaborator') }}"
               class="form-control form-control-sm" placeholder="Colaborador / Sucursal / Cédula"
               style="min-width:200px;">
        <select name="branch_id" class="form-control form-control-sm" style="max-width:160px;">
            <option value="">Todas las sucursales</option>
            @foreach($branches as $b)
                <option value="{{ $b->id }}" {{ request('branch_id')==$b->id?'selected':'' }}>{{ $b->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-filter"></i> Filtrar
        </button>
        @if(request()->hasAny(['collaborator','branch_id']))
            <a href="{{ route('assets.loans.index', ['filter'=>$filter]) }}" class="btn-corp btn-corp-outline btn-corp-sm">
                <i class="fas fa-times"></i> Limpiar
            </a>
        @endif
    </form>
</div>

{{-- Tabla --}}
<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-{{ $current['icon'] }}"></i>
            Préstamos {{ $current['label'] }} — {{ $loans->total() }} registro(s)
        </span>
        <button type="button" id="btn-toggle-det"
                class="btn-corp btn-corp-outline btn-corp-sm"
                onclick="toggleDet()">
            <i class="fas fa-table"></i>
            <span id="lbl-det">Ver detalles</span>
        </button>
    </div>

    <div class="table-responsive">
        <table class="corp-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Activo</th>
                    <th class="col-det">Marca / Modelo</th>
                    <th class="col-det">Serial</th>
                    <th class="col-det">Etiqueta</th>
                    <th class="col-det">Cód. Fijo</th>
                    <th>Destino</th>
                    <th>Tipo</th>
                    <th>Inicio</th>
                    <th>Vence</th>
                    <th>Estado</th>
                    <th>Por</th>
                    <th class="text-center" style="width:70px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($loans as $loan)
                @php
                    $statusBs = match($loan->status) { 'activo' => 'bs-success', 'vencido' => 'bs-danger', default => 'bs-gray' };
                @endphp
                <tr>
                    <td style="color:var(--corp-muted);font-size:.78rem;">{{ $loan->id }}</td>
                    <td>
                        <code class="td-code" style="font-size:.78rem;">{{ $loan->asset?->internal_code }}</code>
                        <small class="d-block" style="color:var(--corp-muted);">{{ $loan->asset?->type?->name }}</small>
                    </td>
                    <td class="col-det" style="font-size:.82rem;">
                        <span style="font-weight:600;">{{ $loan->asset?->brand ?? '—' }}</span>
                        <small class="d-block" style="color:var(--corp-muted);">{{ $loan->asset?->model ?? '' }}</small>
                    </td>
                    <td class="col-det"><code style="font-size:.73rem;">{{ $loan->asset?->serial ?? '—' }}</code></td>
                    <td class="col-det"><code style="font-size:.73rem;">{{ $loan->asset?->asset_tag ?? '—' }}</code></td>
                    <td class="col-det"><code style="font-size:.73rem;">{{ $loan->asset?->fixed_asset_code ?? '—' }}</code></td>
                    <td>
                        @if($loan->destination_type === 'branch')
                            <small style="font-weight:600;"><i class="fas fa-building mr-1" style="color:var(--corp-muted);"></i>{{ $loan->destinationBranch?->name ?? '—' }}</small>
                        @else
                            <small style="font-weight:600;">{{ $loan->collaborator?->full_name ?? '—' }}</small>
                            <small class="d-block" style="color:var(--corp-muted);">{{ $loan->collaborator?->document }}</small>
                        @endif
                    </td>
                    <td>
                        @if($loan->destination_type === 'branch')
                            <span class="bs bs-purple">Sucursal</span>
                        @else
                            <span class="bs bs-info">Colaborador</span>
                        @endif
                    </td>
                    <td style="font-size:.78rem;color:var(--corp-muted);">{{ $loan->start_date?->format('d/m/Y') }}</td>
                    <td style="font-size:.78rem;">
                        <span style="{{ $loan->status==='vencido' ? 'color:#dc2626;font-weight:600;' : 'color:var(--corp-muted);' }}">
                            {{ $loan->end_date?->format('d/m/Y') }}
                        </span>
                        @if($loan->status==='activo')
                            <small class="d-block" style="color:var(--corp-muted);">{{ $loan->daysRemaining() }} día(s)</small>
                        @elseif($loan->status==='vencido')
                            <small class="d-block" style="color:#dc2626;">Vencido</small>
                        @endif
                    </td>
                    <td><span class="bs {{ $statusBs }}">{{ ucfirst($loan->status) }}</span></td>
                    <td style="font-size:.78rem;color:var(--corp-muted);">{{ $loan->creator?->name ?? '—' }}</td>
                    <td class="text-center" style="white-space:nowrap;">
                        <a href="{{ route('assets.loans.show', $loan) }}" class="btn-corp-icon" title="Ver detalle">
                            <i class="fas fa-eye"></i>
                        </a>
                        @if($loan->status !== 'devuelto')
                        <a href="{{ route('assets.loans.return', $loan) }}" class="btn-corp-icon ml-1"
                           title="Devolver" style="color:#d97706 !important;border-color:#d97706 !important;">
                            <i class="fas fa-undo"></i>
                        </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="13">
                        <div class="corp-empty">
                            <i class="fas fa-handshake"></i>
                            <h6>Sin préstamos</h6>
                            <p>No hay préstamos {{ $filter !== 'all' ? $current['label']|lower : '' }} en este momento.</p>
                            @can('assets.assign')
                            <a href="{{ route('assets.loans.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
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
    <div class="corp-card-footer">{{ $loans->withQueryString()->links() }}</div>
    @endif
</div>

{{-- Modal exportar --}}
<div class="modal fade" id="modalExportLoans" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title font-weight-bold">
                    <i class="fas fa-file-csv mr-1 text-success"></i> Exportar Préstamos
                </h6>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-3">
                <p class="text-muted small mb-3">Selecciona qué préstamos descargar:</p>
                <div class="list-group list-group-flush">
                    <a href="{{ route('assets.loans.export', ['filter'=>'activo']) }}"
                       class="list-group-item list-group-item-action py-2 px-3">
                        <i class="fas fa-handshake mr-2"></i> Solo <strong>Activos</strong>
                        <span class="badge badge-light float-right">{{ $activoCount }}</span>
                    </a>
                    <a href="{{ route('assets.loans.export', ['filter'=>'vencido']) }}"
                       class="list-group-item list-group-item-action py-2 px-3">
                        <i class="fas fa-exclamation-triangle mr-2"></i> Solo <strong>Vencidos</strong>
                        <span class="badge badge-light float-right">{{ $vencidoCount }}</span>
                    </a>
                    <a href="{{ route('assets.loans.export', ['filter'=>'devuelto']) }}"
                       class="list-group-item list-group-item-action py-2 px-3">
                        <i class="fas fa-undo mr-2"></i> Solo <strong>Devueltos</strong>
                        <span class="badge badge-light float-right">{{ $devueltoCount }}</span>
                    </a>
                    <a href="{{ route('assets.loans.export') }}"
                       class="list-group-item list-group-item-action py-2 px-3">
                        <i class="fas fa-list mr-2"></i> <strong>Todos</strong> los préstamos
                        <span class="badge badge-light float-right">{{ $activoCount + $vencidoCount + $devueltoCount }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
(function () {
    var LS_KEY = 'axvos_det_otro_loans';
    var shown  = localStorage.getItem(LS_KEY) === '1';

    function applyDet() {
        document.querySelectorAll('.col-det').forEach(function (el) {
            el.style.display = shown ? '' : 'none';
        });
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
