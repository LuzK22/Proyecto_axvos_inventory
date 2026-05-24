@extends('adminlte::page')

@section('title', 'Historial de Asignaciones TI')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('tech.assignments.hub') }}">Asignaciones TI</a></li>
        <li class="active">Historial</li>
    </ul>
    <a href="{{ route('tech.assignments.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')

<div class="alert alert-light border mb-3 py-2" style="border-radius:var(--corp-radius);font-size:.82rem;">
    <i class="fas fa-info-circle mr-1 text-primary"></i>
    <strong>Alcance:</strong> este módulo muestra solo el historial de asignaciones TI (entregas/devoluciones).
    El historial de bajas se gestiona en <strong>Bajas TI</strong>.
</div>

{{-- Filtros --}}
<div class="corp-filter-card">
    <form method="GET" action="{{ route('tech.history.index') }}">
        <div class="d-flex flex-wrap align-items-end" style="gap:8px;">
            <div>
                <label class="d-block" style="font-size:.78rem;font-weight:600;color:var(--corp-muted);margin-bottom:3px;">
                    Colaborador (nombre o cédula)
                </label>
                <input type="text" name="collaborator" class="form-control form-control-sm"
                       value="{{ request('collaborator') }}"
                       placeholder="Ej: Juan García o 123456789" style="min-width:260px;">
            </div>
            <div>
                <label class="d-block" style="font-size:.78rem;font-weight:600;color:var(--corp-muted);margin-bottom:3px;">Estado</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="">Todos</option>
                    <option value="activa"   {{ request('status') === 'activa'   ? 'selected' : '' }}>Activa</option>
                    <option value="devuelta" {{ request('status') === 'devuelta' ? 'selected' : '' }}>Devuelta</option>
                </select>
            </div>
            <button type="submit" class="btn-corp btn-corp-primary btn-corp-sm">
                <i class="fas fa-search"></i> Buscar
            </button>
            @if(request('collaborator') || request('status'))
                <a href="{{ route('tech.history.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                    <i class="fas fa-times"></i> Limpiar
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Resultados --}}
<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-list"></i> Historial de Asignaciones TI
        </span>
        <span class="bs bs-info">{{ $assignments->total() }} registro(s)</span>
    </div>

    <div class="table-responsive">
        <table class="corp-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Receptor</th>
                    <th>Modalidad</th>
                    <th>Activos</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Registrado por</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assignments as $assignment)
                @php
                    $mod = $assignment->collaborator->modalidad_trabajo ?? ($assignment->work_modality ?? 'presencial');
                    $modBs  = match($mod) { 'remoto' => 'bs-info', 'hibrido' => 'bs-warning', default => 'bs-success' };
                    $modLbl = match($mod) { 'remoto' => 'Remoto', 'hibrido' => 'Híbrido', default => 'Presencial' };
                @endphp
                <tr>
                    <td style="color:var(--corp-muted);font-size:.78rem;">#{{ $assignment->id }}</td>
                    <td>
                        @if($assignment->collaborator)
                            <a href="{{ route('collaborators.show', $assignment->collaborator) }}"
                               style="font-weight:600;color:var(--corp-text);text-decoration:none;">
                                {{ $assignment->collaborator->full_name }}
                            </a>
                            <small class="d-block" style="color:var(--corp-muted);">CC {{ $assignment->collaborator->document }}</small>
                        @else
                            <span style="font-weight:600;">
                                {{ $assignment->area?->name ? 'Área: ' . $assignment->area->name : 'Sin colaborador' }}
                            </span>
                            <small class="d-block" style="color:var(--corp-muted);">
                                {{ \App\Models\Assignment::destinationLabel($assignment->destination_type ?? 'collaborator') }}
                            </small>
                        @endif
                    </td>
                    <td><span class="bs {{ $modBs }}">{{ $modLbl }}</span></td>
                    <td>
                        <small>
                            @foreach($assignment->assignmentAssets->take(2) as $aa)
                                <span style="color:{{ $aa->isReturned() ? 'var(--corp-muted)' : 'var(--corp-primary)' }};">
                                    {{ $aa->asset->internal_code }}@if(!$loop->last), @endif
                                </span>
                            @endforeach
                            @if($assignment->assignmentAssets->count() > 2)
                                <span style="color:var(--corp-muted);">+{{ $assignment->assignmentAssets->count() - 2 }} más</span>
                            @endif
                        </small>
                    </td>
                    <td style="font-size:.78rem;color:var(--corp-muted);">{{ $assignment->assignment_date->format('d/m/Y') }}</td>
                    <td>
                        @if($assignment->status === 'activa')
                            <span class="bs bs-success">Activa</span>
                        @else
                            <span class="bs bs-gray">Devuelta</span>
                        @endif
                    </td>
                    <td style="font-size:.78rem;color:var(--corp-muted);">{{ $assignment->assignedBy?->name ?? '—' }}</td>
                    <td class="text-center">
                        <a href="{{ route('tech.assignments.show', $assignment) }}" class="btn-corp-icon" title="Ver detalle">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8">
                        <div class="corp-empty">
                            <i class="fas fa-inbox"></i>
                            <h6>Sin registros</h6>
                            <p>No se encontraron asignaciones con los filtros aplicados.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($assignments->hasPages())
    <div class="corp-card-footer">
        {{ $assignments->withQueryString()->links() }}
    </div>
    @endif
</div>

@stop
