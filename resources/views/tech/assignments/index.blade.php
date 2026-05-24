@extends('adminlte::page')

@section('title', 'Asignaciones TI')

@section('css')
@include('partials._corp-styles')
<style>
.avatar-mini {
    width: 38px; height: 38px;
    background: linear-gradient(135deg, var(--corp-primary) 0%, #1d4ed8 100%);
    color: #fff; font-size: .85rem; font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    border-radius: 50%;
    box-shadow: 0 2px 4px rgba(15,76,129,.1);
    border: 2px solid #fff;
    flex-shrink: 0;
}
.badge-soft         { background: var(--corp-primary-soft); color: var(--corp-primary); border:1px solid #d0e7ff; }
.badge-soft-success { background: #ecfdf5; color: #065f46; border:1px solid #a7f3d0; }
.badge-soft-info    { background: #f0f9ff; color: #0369a1; border:1px solid #bae6fd; }
.badge-soft-warning { background: #fffbeb; color: #92400e; border:1px solid #fde68a; }
.badge-soft-secondary { background: #f1f5f9; color: #475569; border:1px solid #cbd5e1; }
.badge-soft, .badge-soft-success, .badge-soft-info, .badge-soft-warning, .badge-soft-secondary {
    padding: .2rem .55rem; font-weight: 600; font-size: .72rem; border-radius: var(--corp-radius-sm);
    display: inline-flex; align-items: center;
}
</style>
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('tech.assignments.hub') }}">Asignaciones TI</a></li>
        <li class="active">Listado</li>
    </ul>
    <div class="d-flex" style="gap:6px;">
        <a href="{{ route('tech.assignments.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
        @can('tech.assets.assign')
        <a href="{{ route('tech.assignments.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-plus"></i> Nueva Asignación
        </a>
        @endcan
    </div>
</div>
@stop

@section('content')
@include('partials._alerts')

<div class="custom-card">
    <div class="custom-card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 1.05rem;">
            <i class="fas fa-users-cog mr-2 text-primary"></i> Asignaciones Activas por Colaborador
        </h5>
    </div>
    
    <div class="card-body p-0">
        @if($groupedAssignments->isEmpty())
            <div class="text-center p-5 text-muted">
                <i class="fas fa-user-shield fa-3x mb-3 text-muted" style="opacity: 0.5;"></i>
                <h5 class="font-weight-bold">Sin asignaciones activas</h5>
                <p class="small text-muted mb-4">Actualmente no existen activos de tecnología entregados a colaboradores.</p>
                @can('tech.assets.assign')
                    <a href="{{ route('tech.assignments.create') }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus mr-1"></i> Crear primera asignación
                    </a>
                @endcan
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="tbl-head">
                        <tr>
                            <th class="pl-4">Colaborador</th>
                            <th>Modalidad</th>
                            <th>Sucursal</th>
                            <th>Entorno / Destino</th>
                            <th class="text-center">Actas Firmadas</th>
                            <th class="text-center">Equipos en Uso</th>
                            <th>Última Entrega</th>
                            <th class="text-right pr-4" width="180">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($groupedAssignments as $group)
                        @php
                            $collaborator = $group['collaborator'];
                            $latest = $group['latest_assignment'];
                            $mod = $collaborator->modalidad_trabajo ?? 'presencial';
                            
                            $badgeClass = match($mod) { 
                                'remoto' => 'badge-soft-info', 
                                'hibrido' => 'badge-soft-warning', 
                                default => 'badge-soft-success' 
                            };
                            $modLabel = match($mod) { 
                                'remoto' => 'Remoto', 
                                'hibrido' => 'Híbrido', 
                                default => 'Presencial' 
                            };
                            
                            // Calcular iniciales para el mini-avatar
                            $words = explode(' ', trim($collaborator->full_name));
                            $initials = '';
                            if (count($words) >= 2) {
                                $initials = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
                            } else {
                                $initials = strtoupper(substr($words[0] ?? 'C', 0, 2));
                            }
                        @endphp
                        <tr>
                            <td class="pl-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="avatar-mini">
                                        {{ $initials }}
                                    </div>
                                    <div>
                                        <span class="font-weight-bold text-dark" style="font-size: 0.9rem;">{{ $collaborator->full_name }}</span><br>
                                        <small class="text-muted">CC {{ $collaborator->document }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $badgeClass }}">{{ $modLabel }}</span>
                            </td>
                            <td>
                                <span class="badge badge-soft-secondary">
                                    <i class="fas fa-map-marker-alt mr-1 text-muted"></i> {{ $collaborator->branch?->name ?? '-' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-2" style="max-width: 250px;">
                                    @forelse($group['destination_labels'] as $label)
                                        <span class="badge badge-light border text-xs" style="background:#f8fafc; border-color:#e2e8f0 !important; color:#475569;">
                                            <i class="fas fa-tag mr-1 text-muted" style="font-size:0.65rem;"></i>{{ $label }}
                                        </span>
                                    @empty
                                        <span class="text-muted small">—</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge-soft font-weight-bold">{{ $group['assignments_count'] }} actas</span>
                            </td>
                            <td class="text-center">
                                <span class="badge-soft-success font-weight-bold">{{ $group['assets_count'] }} activos</span>
                            </td>
                            <td>
                                <span class="font-weight-bold text-dark">{{ optional($latest->assignment_date)->format('d/m/Y') ?? '—' }}</span><br>
                                <small class="text-muted">Acta #{{ $latest->id }}</small>
                            </td>
                            <td class="text-right pr-4" style="white-space:nowrap;">
                                <a href="{{ route('tech.expediente.show', $collaborator) }}"
                                   class="btn btn-sm btn-primary btn-action mr-1"
                                   title="Ver expediente digital y detalles">
                                    <i class="fas fa-eye mr-1"></i> Expediente
                                </a>
                                @can('tech.assets.assign')
                                    <a href="{{ route('tech.assignments.create', ['collaborator_id' => $collaborator->id]) }}"
                                       class="btn btn-sm btn-outline-success btn-action"
                                       title="Entregar nuevos activos TI">
                                        <i class="fas fa-plus"></i>
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    @include('partials._skeleton-table', ['cols' => 6, 'rows' => 8])
                </table>
            </div>
        @endif
    </div>
</div>
@stop

@section('js')
<script>
setTimeout(() => document.querySelectorAll('.alert.show').forEach(el => el.classList.remove('show')), 4000);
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
