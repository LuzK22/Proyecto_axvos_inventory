@extends('adminlte::page')
@section('title', 'Solicitudes de Baja — ' . $category)

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
    <div class="d-flex align-items-center" style="gap:12px;">
        <div style="width:40px;height:40px;border-radius:9px;background:rgba(220,38,38,.08);border:1.5px solid rgba(220,38,38,.2);display:flex;align-items:center;justify-content:center;color:#dc2626;font-size:1.1rem;flex-shrink:0;">
            <i class="fas fa-ban"></i>
        </div>
        <div>
            <h1 class="m-0" style="font-size:1.1rem;font-weight:800;color:var(--ax-text,#1e293b);line-height:1.1;">
                Solicitudes de Baja — {{ $category === 'TI' ? 'Tecnología' : 'Otros Activos' }}
                @if($pendingCount > 0)
                    <span style="display:inline-flex;align-items:center;gap:3px;padding:1px 8px;background:#dc2626;color:#fff;border-radius:20px;font-size:.63rem;font-weight:700;vertical-align:middle;margin-left:4px;">
                        {{ $pendingCount }} pendiente(s)
                    </span>
                @endif
            </h1>
            <p style="font-size:.72rem;color:var(--ax-text-2,#64748b);margin:1px 0 0;">
                Bajas y desincorporaciones — no incluye historial de asignaciones
            </p>
        </div>
    </div>
    <div class="d-flex align-items-center" style="gap:6px;">
        @can($category === 'TI' ? 'tech.assets.disposal.request' : 'assets.disposal.request')
        <a href="{{ route($category === 'TI' ? 'tech.disposals.create' : 'assets.disposals.create') }}"
           style="display:inline-flex;align-items:center;gap:5px;padding:6px 13px;border-radius:20px;background:#dc2626;color:#fff;font-size:.74rem;font-weight:700;text-decoration:none;border:none;transition:all .15s;"
           onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
            <i class="fas fa-plus"></i> Nueva Solicitud
        </a>
        @endcan
        <a href="{{ route($category === 'TI' ? 'tech.disposals.hub' : 'assets.disposals.hub') }}"
           style="display:inline-flex;align-items:center;gap:5px;padding:6px 13px;border-radius:20px;background:var(--ax-surface,#fff);color:var(--ax-text-2,#64748b);font-size:.74rem;font-weight:600;text-decoration:none;border:1.5px solid var(--ax-border,#e2e8f0);transition:all .15s;"
           onmouseover="this.style.borderColor='var(--ax-p,#00b4d8)';this.style.color='var(--ax-p,#00b4d8)'"
           onmouseout="this.style.borderColor='var(--ax-border,#e2e8f0)';this.style.color='var(--ax-text-2,#64748b)'">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
</div>
@stop

@section('content')
@include('partials._alerts')

{{-- Filtros de estado AXVOS-style --}}
<div class="mb-3 d-flex align-items-center flex-wrap" style="gap:6px;">
    <div class="d-flex" style="gap:4px;background:var(--ax-surface,#fff);padding:4px;border-radius:24px;border:1px solid var(--ax-border,#e2e8f0);box-shadow:0 1px 3px rgba(0,0,0,.04);">
        <a href="{{ route($selfRoute, ['filter'=>'pending']) }}"
           style="display:inline-flex;align-items:center;gap:4px;padding:4px 12px;border-radius:20px;font-size:.72rem;font-weight:600;text-decoration:none;transition:all .14s;
                  {{ $filter==='pending' ? 'background:#d97706;color:#fff;' : 'color:#d97706;background:transparent;' }}">
            <i class="fas fa-clock"></i> Pendientes
            @if($pendingCount > 0)
            <span style="background:rgba(255,255,255,.3);border-radius:10px;padding:0 5px;font-size:.65rem;">{{ $pendingCount }}</span>
            @endif
        </a>
        <a href="{{ route($selfRoute, ['filter'=>'approved']) }}"
           style="display:inline-flex;align-items:center;gap:4px;padding:4px 12px;border-radius:20px;font-size:.72rem;font-weight:600;text-decoration:none;transition:all .14s;
                  {{ $filter==='approved' ? 'background:#16a34a;color:#fff;' : 'color:#16a34a;background:transparent;' }}">
            <i class="fas fa-check"></i> Aprobadas
        </a>
        <a href="{{ route($selfRoute, ['filter'=>'rejected']) }}"
           style="display:inline-flex;align-items:center;gap:4px;padding:4px 12px;border-radius:20px;font-size:.72rem;font-weight:600;text-decoration:none;transition:all .14s;
                  {{ $filter==='rejected' ? 'background:#dc2626;color:#fff;' : 'color:#dc2626;background:transparent;' }}">
            <i class="fas fa-times"></i> Rechazadas
        </a>
        <a href="{{ route($selfRoute, ['filter'=>'all']) }}"
           style="display:inline-flex;align-items:center;gap:4px;padding:4px 12px;border-radius:20px;font-size:.72rem;font-weight:600;text-decoration:none;transition:all .14s;
                  {{ $filter==='all' ? 'background:var(--ax-text-2,#64748b);color:#fff;' : 'color:var(--ax-text-2,#64748b);background:transparent;' }}">
            Todas
        </a>
    </div>
    @can('assets.approve.deletion')
    <a href="{{ route('deletion-requests.index', ['filter'=>'pending']) }}"
       style="display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:20px;background:var(--ax-surface,#fff);color:var(--ax-p,#00b4d8);font-size:.72rem;font-weight:600;text-decoration:none;border:1.5px solid var(--ax-p-border,rgba(0,180,216,.25));transition:all .14s;">
        <i class="fas fa-user-shield"></i> Vista Aprobador
    </a>
    @endcan
</div>

<div style="background:var(--ax-surface,#fff);border:1px solid var(--ax-border,#e5e7eb);border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.06);overflow:hidden;">
    <div class="p-0">
        <table class="table table-hover table-sm mb-0" style="font-size:.78rem;">
            <thead class="thead-light">
                <tr>
                    <th class="pl-3">Activo</th>
                    <th>Tipo / Descripción</th>
                    <th>Sucursal</th>
                    <th>Motivo</th>
                    <th>Solicitado por</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th class="text-center">Resolución</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                <tr>
                    <td class="pl-3">
                        <code style="font-size:.78rem;">{{ $req->asset->internal_code ?? 'N/A' }}</code>
                    </td>
                    <td>
                        <small>{{ $req->asset->type?->name ?? '—' }}</small><br>
                        <small class="text-muted">{{ $req->asset->brand }} {{ $req->asset->model }}</small>
                    </td>
                    <td><small>{{ $req->asset->branch?->name ?? '—' }}</small></td>
                    <td>
                        <span class="badge badge-secondary" style="font-size:.7rem;">{{ $req->reason_label }}</span>
                        @if($req->notes)
                            <br><small class="text-muted">{{ Str::limit($req->notes, 55) }}</small>
                        @endif
                    </td>
                    <td><small>{{ $req->requestedBy?->name ?? '—' }}</small></td>
                    <td><small>{{ $req->created_at->format('d/m/Y H:i') }}</small></td>
                    <td>
                        @php
                            $colors = ['pending'=>'warning','approved'=>'success','rejected'=>'danger'];
                            $labels = ['pending'=>'Pendiente','approved'=>'Aprobada','rejected'=>'Rechazada'];
                        @endphp
                        <span class="badge badge-{{ $colors[$req->status] ?? 'secondary' }}" style="font-size:.7rem;">
                            {{ $labels[$req->status] ?? $req->status }}
                        </span>
                    </td>
                    <td class="text-center">
                        @if($req->status === 'pending')
                            @can('assets.approve.deletion')
                            <form method="POST" action="{{ route('deletion-requests.approve', $req) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-xs btn-success"
                                        onclick="return confirm('¿Aprobar la baja de {{ $req->asset->internal_code }}?')"
                                        title="Aprobar">
                                    <i class="fas fa-check"></i> Aprobar
                                </button>
                            </form>
                            <button type="button" class="btn btn-xs btn-outline-danger"
                                    onclick="openRejectModal({{ $req->id }}, '{{ $req->asset->internal_code }}')"
                                    title="Rechazar">
                                <i class="fas fa-times"></i>
                            </button>
                            @else
                            <small class="text-muted">Esperando aprobación</small>
                            @endcan
                        @else
                            <small class="text-muted">
                                {{ $req->resolvedBy?->name ?? '—' }}<br>
                                {{ $req->resolved_at?->format('d/m/Y') }}
                            </small>
                            @if($req->status === 'rejected' && $req->rejection_notes)
                                <br><small class="text-danger">{{ Str::limit($req->rejection_notes, 40) }}</small>
                            @endif
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-5">
                        <i class="fas fa-inbox fa-2x d-block mb-2" style="opacity:.2;"></i>
                        No hay solicitudes
                        {{ $filter === 'pending' ? 'pendientes' : ($filter === 'approved' ? 'aprobadas' : ($filter === 'rejected' ? 'rechazadas' : '')) }}.
                        @if($filter === 'pending')
                        <div class="mt-2">
                            @can($category === 'TI' ? 'tech.assets.disposal.request' : 'assets.disposal.request')
                            <a href="{{ route($category === 'TI' ? 'tech.disposals.create' : 'assets.disposals.create') }}"
                               class="btn btn-sm btn-outline-danger">
                                <i class="fas fa-plus mr-1"></i> Crear primera solicitud
                            </a>
                            @endcan
                        </div>
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($requests->hasPages())
    <div style="padding:10px 14px;border-top:1px solid var(--ax-border,#e5e7eb);background:var(--ax-surface-2,#f8fafc);">
        {{ $requests->links() }}
    </div>
    @endif
</div>

{{-- Modal Rechazo (solo visible para aprobadores) --}}
@can('assets.approve.deletion')
<div class="modal fade" id="modalReject" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form id="formReject" method="POST">@csrf
            <div class="modal-content">
                <div class="modal-header bg-danger text-white py-2">
                    <h6 class="modal-title mb-0"><i class="fas fa-times mr-1"></i> Rechazar Solicitud</h6>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="small mb-2">Activo: <strong id="rejectCode"></strong></p>
                    <div class="form-group mb-0">
                        <label class="small font-weight-bold">Motivo del rechazo <span class="text-danger">*</span></label>
                        <textarea name="rejection_notes" class="form-control form-control-sm" rows="3" required
                                  placeholder="Explique por qué se rechaza..."></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm">Rechazar</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan
@stop

@section('css')
@include('partials.hub-css')
@stop

@section('js')
<script>
function openRejectModal(reqId, code) {
    document.getElementById('rejectCode').textContent = code;
    document.getElementById('formReject').action = '/admin/deletion-requests/' + reqId + '/reject';
    document.getElementById('formReject').querySelector('textarea').value = '';
    $('#modalReject').modal('show');
}
</script>
@stop
