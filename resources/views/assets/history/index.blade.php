@extends('adminlte::page')
@section('title', 'Historial - Otros Activos')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('assets.hub') }}">Otros Activos</a></li>
        <li class="active">Historial</li>
    </ul>
    <a href="{{ route('assets.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver al Hub
    </a>
</div>
@stop

@section('content')
@include('partials._alerts')

{{-- KPIs de resumen --}}
<div class="row mb-3">
    <div class="col-6 col-md-3 mb-2">
        <div class="corp-card" style="padding:.75rem 1rem;">
            <div style="font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--corp-muted);">Activos OTRO</div>
            <div style="font-size:1.5rem;font-weight:900;color:var(--corp-text);">{{ $totalAssetsCount }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="corp-card" style="padding:.75rem 1rem;">
            <div style="font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--corp-muted);">Asignaciones activas</div>
            <div style="font-size:1.5rem;font-weight:900;color:#0369a1;">{{ $activeAssignmentsCount }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="corp-card" style="padding:.75rem 1rem;">
            <div style="font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--corp-muted);">Préstamos activos</div>
            <div style="font-size:1.5rem;font-weight:900;color:#92400e;">{{ $activeLoansCount }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="corp-card" style="padding:.75rem 1rem;">
            <div style="font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--corp-muted);">Disponibles</div>
            <div style="font-size:1.5rem;font-weight:900;color:#065f46;">{{ $availableAssetsCount }}</div>
        </div>
    </div>
</div>

{{-- Filtros --}}
<div class="corp-filter-card">
    <form method="GET" class="d-flex flex-wrap align-items-center" style="gap:8px;">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm"
               placeholder="Código, marca, modelo, colaborador..." style="min-width:280px;">
        <select name="event_type" class="form-control form-control-sm" style="max-width:180px;">
            <option value="">Todos los eventos</option>
            @foreach($eventTypes as $key => $label)
                <option value="{{ $key }}" {{ request('event_type') === $key ? 'selected' : '' }}>
                    {{ $label }}
                </option>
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
        <button type="submit" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-filter"></i> Filtrar
        </button>
        @if(request()->hasAny(['q', 'event_type', 'subcategory']))
            <a href="{{ route('assets.history.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                <i class="fas fa-times"></i> Limpiar
            </a>
        @endif
    </form>
</div>

{{-- Eventos --}}
<div class="corp-card mb-3">
    <div class="corp-card-header" style="cursor:pointer;" data-toggle="collapse" data-target="#eventsSection">
        <span class="corp-card-title">
            <i class="fas fa-stream"></i> Eventos de historial
        </span>
        <span class="bs bs-primary">{{ $events->total() }}</span>
    </div>
    <div id="eventsSection">
        <div class="table-responsive">
            <table class="corp-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Activo</th>
                        <th>Evento</th>
                        <th>Detalle</th>
                        <th>Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                    <tr>
                        <td style="font-size:.78rem;color:var(--corp-muted);">{{ $event->created_at?->format('d/m/Y H:i') }}</td>
                        <td>
                            <code class="td-code" style="font-size:.78rem;">{{ $event->asset?->internal_code ?? '—' }}</code>
                            <small class="d-block" style="color:var(--corp-muted);">{{ $event->asset?->type?->name ?? '—' }}</small>
                        </td>
                        <td>
                            <span class="badge badge-{{ $event->event_color }}" style="font-size:.68rem;">
                                {{ $event->event_label }}
                            </span>
                        </td>
                        <td><small>{{ $event->notes ?: '—' }}</small></td>
                        <td style="font-size:.78rem;color:var(--corp-muted);">{{ $event->user?->name ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5">
                            <div class="corp-empty">
                                <i class="fas fa-inbox"></i>
                                <h6>Sin eventos</h6>
                                <p>No hay eventos para los filtros seleccionados.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($events->hasPages())
            <div class="corp-card-footer">{{ $events->links() }}</div>
        @endif
    </div>
</div>

{{-- Asignaciones --}}
<div class="corp-card mb-3">
    <div class="corp-card-header" style="cursor:pointer;" data-toggle="collapse" data-target="#assignmentsSection">
        <span class="corp-card-title">
            <i class="fas fa-user-tag"></i> Historial de asignaciones
        </span>
        <span class="bs bs-info">{{ $assignmentsHistory->total() }}</span>
    </div>
    <div id="assignmentsSection" class="collapse">
        <div class="table-responsive">
            <table class="corp-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Destinatario</th>
                        <th>Activos</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assignmentsHistory as $a)
                    <tr>
                        <td style="color:var(--corp-muted);font-size:.78rem;">#{{ $a->id }}</td>
                        <td style="font-size:.85rem;">{{ $a->recipient_name }}</td>
                        <td><span class="bs bs-primary">{{ $a->assignmentAssets->count() }}</span></td>
                        <td style="font-size:.78rem;color:var(--corp-muted);">{{ $a->assignment_date?->format('d/m/Y') }}</td>
                        <td><span class="bs {{ $a->status === 'activa' ? 'bs-success' : 'bs-gray' }}">{{ ucfirst($a->status) }}</span></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-4" style="color:var(--corp-muted);">Sin asignaciones registradas.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($assignmentsHistory->hasPages())
            <div class="corp-card-footer">{{ $assignmentsHistory->links() }}</div>
        @endif
    </div>
</div>

{{-- Activos registrados --}}
<div class="corp-card">
    <div class="corp-card-header" style="cursor:pointer;" data-toggle="collapse" data-target="#assetsSection">
        <span class="corp-card-title">
            <i class="fas fa-boxes"></i> Activos registrados
        </span>
        <span class="bs bs-success">{{ $assets->total() }}</span>
    </div>
    <div id="assetsSection" class="collapse">
        <div class="table-responsive">
            <table class="corp-table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Tipo</th>
                        <th>Marca / Modelo</th>
                        <th>Estado</th>
                        <th>Fecha registro</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assets as $asset)
                    <tr>
                        <td class="td-code">{{ $asset->internal_code }}</td>
                        <td style="font-size:.82rem;">{{ $asset->type?->name ?? '—' }}</td>
                        <td style="font-size:.82rem;">{{ trim(($asset->brand ?? '') . ' ' . ($asset->model ?? '')) ?: '—' }}</td>
                        <td>
                            @if($asset->status)
                                <span class="badge badge-pill" style="background:{{ $asset->status->color ?? '#6c757d' }};color:#fff;font-size:.68rem;">
                                    {{ $asset->status->name }}
                                </span>
                            @else
                                <span style="color:var(--corp-muted-light);">—</span>
                            @endif
                        </td>
                        <td style="font-size:.78rem;color:var(--corp-muted);">{{ $asset->created_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-4" style="color:var(--corp-muted);">Sin activos registrados.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($assets->hasPages())
            <div class="corp-card-footer">{{ $assets->links() }}</div>
        @endif
    </div>
</div>
@stop
