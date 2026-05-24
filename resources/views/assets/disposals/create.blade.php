@extends('adminlte::page')
@section('title', 'Nueva Solicitud de Baja — Otros Activos')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('assets.hub') }}">Otros Activos</a></li>
        <li><a href="{{ route('assets.disposals.index') }}">Bajas OTRO</a></li>
        <li class="active">Nueva Solicitud</li>
    </ul>
    <a href="{{ route('assets.disposals.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')
@include('partials._alerts')

<div class="row">
    <div class="col-lg-8">

        <div class="corp-card mb-3">
            <div class="corp-card-header">
                <span class="corp-card-title">
                    <i class="fas fa-boxes" style="color:#991b1b;"></i>
                    Seleccionar Activo General (OTRO)
                </span>
            </div>
            <div style="padding:1rem;">
                <input type="text" id="assetSearch" class="form-control form-control-sm mb-2"
                       placeholder="Buscar por código, tipo, nombre, serial...">

                @if($assets->isEmpty())
                <div class="alert alert-info mb-0">
                    <i class="fas fa-info-circle mr-1"></i>
                    No hay Otros Activos disponibles para solicitar baja.
                </div>
                @else
                <div style="max-height:380px;overflow-y:auto;border:1px solid var(--corp-border);border-radius:var(--corp-radius);">
                    <table class="corp-table" style="margin-bottom:0;">
                        <thead>
                            <tr>
                                <th style="width:36px;"></th>
                                <th>Código</th>
                                <th>Tipo</th>
                                <th>Nombre / Marca</th>
                                <th>Estado</th>
                                <th>Sucursal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assets as $asset)
                            <tr class="asset-row" style="cursor:pointer;"
                                data-id="{{ $asset->id }}"
                                data-code="{{ $asset->internal_code }}"
                                data-search="{{ strtolower($asset->internal_code . ' ' . $asset->type?->name . ' ' . $asset->brand . ' ' . $asset->model . ' ' . $asset->serial) }}"
                                onclick="selectAsset(this)">
                                <td class="text-center">
                                    <input type="radio" name="_assetSelect" value="{{ $asset->id }}"
                                           class="asset-radio" style="pointer-events:none;">
                                </td>
                                <td><code style="font-size:.78rem;">{{ $asset->internal_code }}</code></td>
                                <td style="font-size:.82rem;">{{ $asset->type?->name ?? '—' }}</td>
                                <td style="font-size:.82rem;">{{ $asset->brand }} {{ $asset->model }}</td>
                                <td>
                                    @if($asset->status)
                                    <span class="badge badge-pill" style="background:{{ $asset->status->color ?? '#6c757d' }};color:#fff;font-size:.65rem;">
                                        {{ $asset->status->name }}
                                    </span>
                                    @endif
                                </td>
                                <td style="font-size:.82rem;">{{ $asset->branch?->name ?? '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>

        <div class="corp-card" id="formCard">
            <div class="corp-card-header">
                <span class="corp-card-title">
                    <i class="fas fa-edit"></i>
                    Justificación de Baja
                </span>
                <span id="selectedAssetBadge" class="bs bs-danger" style="display:none;"></span>
            </div>
            <div style="padding:1rem;">
                <form id="requestForm" method="POST" action="">
                    @csrf
                    <div class="form-group">
                        <label class="text-muted small mb-1">Motivo de Baja <span class="text-danger">*</span></label>
                        <select name="reason" class="form-control form-control-sm" required>
                            <option value="">Seleccionar motivo...</option>
                            <option value="danado">Dañado / Irreparable</option>
                            <option value="obsoleto">Obsoleto / Depreciado</option>
                            <option value="perdido">Perdido / Robado</option>
                            <option value="venta">Venta</option>
                            <option value="donacion">Donación</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="text-muted small mb-1">Descripción / Justificación <span class="text-danger">*</span></label>
                        <textarea name="notes" class="form-control form-control-sm" rows="4" required
                                  placeholder="Describe el estado del activo y por qué se solicita la baja..."></textarea>
                        <small class="text-muted">Esta información llegará al aprobador.</small>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <div class="col-lg-4">
        <div class="corp-card mb-3">
            <div style="padding:1rem;display:flex;flex-direction:column;gap:.75rem;">
                <button type="button" id="btnSubmit" class="btn-corp btn-corp-danger" disabled
                        onclick="submitRequest()" style="width:100%;justify-content:center;">
                    <i class="fas fa-paper-plane"></i> Enviar Solicitud de Baja
                </button>
                <p class="text-muted small mb-0">
                    <i class="fas fa-info-circle mr-1"></i>
                    La solicitud quedará <strong>pendiente de aprobación</strong>.
                </p>
            </div>
        </div>

        <div class="corp-card" style="border-left:4px solid #f59e0b;">
            <div style="padding:.75rem 1rem;">
                <p class="mb-1 text-muted" style="font-size:.72rem;text-transform:uppercase;font-weight:600;letter-spacing:.05em;">Activo seleccionado</p>
                <div id="assetSummary" class="text-muted small">
                    <i class="fas fa-mouse-pointer mr-1"></i> Haz clic en un activo
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
let selectedAssetId = null;

document.getElementById('assetSearch').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.asset-row').forEach(row => {
        row.style.display = row.dataset.search.includes(q) ? '' : 'none';
    });
});

function selectAsset(row) {
    document.querySelectorAll('.asset-row').forEach(r => r.classList.remove('table-danger'));
    document.querySelectorAll('.asset-radio').forEach(r => r.checked = false);
    row.classList.add('table-danger');
    row.querySelector('.asset-radio').checked = true;

    selectedAssetId = row.dataset.id;
    const code = row.dataset.code;

    document.getElementById('requestForm').action = '/assets/' + selectedAssetId + '/deletion-request';
    document.getElementById('selectedAssetBadge').textContent = code;
    document.getElementById('selectedAssetBadge').style.display = '';
    document.getElementById('btnSubmit').disabled = false;
    document.getElementById('assetSummary').innerHTML =
        '<i class="fas fa-box mr-1 text-danger"></i><strong>' + code + '</strong>';
}

function submitRequest() {
    if (!selectedAssetId) return;
    const form   = document.getElementById('requestForm');
    const reason = form.querySelector('[name="reason"]').value;
    const notes  = form.querySelector('[name="notes"]').value;
    if (!reason) { alert('Selecciona el motivo de baja.'); return; }
    if (notes.trim().length < 20) { alert('La descripción debe tener al menos 20 caracteres.'); return; }
    form.submit();
}

window.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const assetId = urlParams.get('asset_id');
    if (assetId) {
        const row = document.querySelector(`.asset-row[data-id="${assetId}"]`);
        if (row) {
            selectAsset(row);
            row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
});
</script>
@stop
