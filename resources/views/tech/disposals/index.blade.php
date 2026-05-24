@extends('adminlte::page')
@section('title', 'Solicitudes de Baja — ' . $category)

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route($category === 'TI' ? 'tech.disposals.hub' : 'assets.disposals.hub') }}">Bajas {{ $category }}</a></li>
        <li class="active">Solicitudes</li>
    </ul>
    <div class="d-flex" style="gap:6px;">
        @can($category === 'TI' ? 'tech.assets.disposal.request' : 'assets.disposal.request')
            <a href="{{ route($category === 'TI' ? 'tech.disposals.create' : 'assets.disposals.create') }}"
               class="btn-corp btn-corp-danger btn-corp-sm">
                <i class="fas fa-plus"></i> Nueva Solicitud
            </a>
        @endcan
        <a href="{{ route($category === 'TI' ? 'tech.disposals.hub' : 'assets.disposals.hub') }}"
           class="btn-corp btn-corp-outline btn-corp-sm">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
</div>
@stop

@section('content')
@include('partials._alerts')

{{-- Tabs --}}
<div class="corp-tabs">
    <a href="{{ route($selfRoute, ['filter'=>'pending']) }}"
       class="corp-tab {{ $filter === 'pending' ? 'active' : '' }}">
        <i class="fas fa-clock"></i> Pendientes
        @if($pendingCount > 0)<span class="tab-count">{{ $pendingCount }}</span>@endif
    </a>
    <a href="{{ route($selfRoute, ['filter'=>'approved']) }}"
       class="corp-tab {{ $filter === 'approved' ? 'active' : '' }}">
        <i class="fas fa-check"></i> Aprobadas
    </a>
    <a href="{{ route($selfRoute, ['filter'=>'rejected']) }}"
       class="corp-tab {{ $filter === 'rejected' ? 'active' : '' }}">
        <i class="fas fa-times"></i> Rechazadas
    </a>
    <a href="{{ route($selfRoute, ['filter'=>'all']) }}"
       class="corp-tab {{ $filter === 'all' ? 'active' : '' }}">
        Todas
    </a>
    @can('assets.approve.deletion')
    <a href="{{ route('deletion-requests.index', ['filter'=>'pending']) }}"
       class="corp-tab" style="margin-left:auto;">
        <i class="fas fa-user-shield"></i> Vista Aprobador
    </a>
    @endcan
</div>

{{-- Tabla --}}
<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-ban" style="color:#dc2626;"></i>
            Solicitudes de Baja — {{ $category === 'TI' ? 'Tecnología' : 'Otros Activos' }}
        </span>
        @if($pendingCount > 0)
            <span class="bs bs-danger">{{ $pendingCount }} pendiente(s)</span>
        @endif
    </div>

    <div class="table-responsive">
        <table class="corp-table">
            <thead>
                <tr>
                    <th>Activo</th>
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
                @php
                    $bsDisp = match($req->status) { 'pending'=>'bs-warning', 'approved'=>'bs-success', 'rejected'=>'bs-danger', default=>'bs-gray' };
                    $lblDisp= match($req->status) { 'pending'=>'Pendiente', 'approved'=>'Aprobada', 'rejected'=>'Rechazada', default=>$req->status };
                @endphp
                <tr>
                    <td class="td-code">{{ $req->asset->internal_code ?? 'N/A' }}</td>
                    <td>
                        <span style="font-size:.82rem;">{{ $req->asset->type?->name ?? '—' }}</span>
                        <small class="d-block" style="color:var(--corp-muted);">{{ $req->asset->brand }} {{ $req->asset->model }}</small>
                    </td>
                    <td>{{ $req->asset->branch?->name ?? '—' }}</td>
                    <td>
                        <span class="bs bs-gray">{{ $req->reason_label }}</span>
                        @if($req->notes)
                            <small class="d-block" style="color:var(--corp-muted);">{{ Str::limit($req->notes, 55) }}</small>
                        @endif
                    </td>
                    <td style="font-size:.82rem;">{{ $req->requestedBy?->name ?? '—' }}</td>
                    <td style="font-size:.78rem;color:var(--corp-muted);">{{ $req->created_at->format('d/m/Y H:i') }}</td>
                    <td><span class="bs {{ $bsDisp }}">{{ $lblDisp }}</span></td>
                    <td class="text-center">
                        @if($req->status === 'pending')
                            @can('assets.approve.deletion')
                                <form method="POST" action="{{ route('deletion-requests.approve', $req) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn-corp btn-corp-success btn-corp-sm"
                                            onclick="return confirm('¿Aprobar la baja de {{ $req->asset->internal_code }}?')"
                                            title="Aprobar">
                                        <i class="fas fa-check"></i> Aprobar
                                    </button>
                                </form>
                                <button type="button" class="btn-corp btn-corp-danger btn-corp-sm ml-1"
                                        onclick="openRejectModal({{ $req->id }}, '{{ $req->asset->internal_code }}')"
                                        title="Rechazar">
                                    <i class="fas fa-times"></i>
                                </button>
                            @else
                                <small style="color:var(--corp-muted);">Esperando aprobación</small>
                            @endcan
                        @else
                            <small style="color:var(--corp-muted);">
                                {{ $req->resolvedBy?->name ?? '—' }}<br>
                                {{ $req->resolved_at?->format('d/m/Y') }}
                            </small>
                            @if($req->status === 'rejected' && $req->rejection_notes)
                                <small class="d-block" style="color:#dc2626;">{{ Str::limit($req->rejection_notes, 40) }}</small>
                            @endif
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8">
                        <div class="corp-empty">
                            <i class="fas fa-inbox"></i>
                            <h6>Sin solicitudes</h6>
                            <p>No hay solicitudes {{ $filter === 'pending' ? 'pendientes' : ($filter === 'approved' ? 'aprobadas' : ($filter === 'rejected' ? 'rechazadas' : '')) }} por el momento.</p>
                            @if($filter === 'pending')
                                @can($category === 'TI' ? 'tech.assets.disposal.request' : 'assets.disposal.request')
                                    <a href="{{ route($category === 'TI' ? 'tech.disposals.create' : 'assets.disposals.create') }}"
                                       class="btn-corp btn-corp-danger btn-corp-sm">
                                        <i class="fas fa-plus"></i> Crear solicitud
                                    </a>
                                @endcan
                            @endif
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($requests->hasPages())
    <div class="corp-card-footer">
        {{ $requests->links() }}
    </div>
    @endif
</div>

{{-- Modal Rechazo --}}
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
