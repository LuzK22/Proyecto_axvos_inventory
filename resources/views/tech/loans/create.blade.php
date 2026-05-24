@extends('adminlte::page')
@section('title', 'Nuevo Préstamo TI')

@section('css')
@include('partials._corp-styles')
<style>
    .avatar-mini {
        width: 44px;
        height: 44px;
        background: linear-gradient(135deg, #0f4c81 0%, #1d4ed8 100%);
        color: #ffffff;
        font-size: 0.95rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        box-shadow: 0 2px 4px rgba(15, 76, 129, 0.15);
    }
    .profile-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
        padding: 1rem;
    }
    .badge-soft-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 0.25rem 0.5rem; font-weight: 600; font-size: 0.75rem; border-radius: 0.375rem; }
    .badge-soft-info { background: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd; padding: 0.25rem 0.5rem; font-weight: 600; font-size: 0.75rem; border-radius: 0.375rem; }
    .badge-soft-warning { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; padding: 0.25rem 0.5rem; font-weight: 600; font-size: 0.75rem; border-radius: 0.375rem; }
</style>
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('tech.loans.hub') }}">Préstamos TI</a></li>
        <li class="active">Nuevo Préstamo</li>
    </ul>
    <a href="{{ route('tech.loans.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')
@include('partials._alerts')

<form method="POST" action="{{ route('tech.loans.store') }}">
@csrf
<div class="row">
    <div class="col-lg-7">
        <div class="card card-outline card-primary mb-3">
            <div class="card-header py-2">
                <h6 class="mb-0 font-weight-bold"><i class="fas fa-laptop mr-1 text-primary"></i> Activo a prestar</h6>
            </div>
            <div class="card-body">
                <input type="text" id="assetSearch" class="form-control form-control-sm mb-2"
                       placeholder="Buscar activo por código, marca, modelo...">
                <select name="asset_id" class="form-control form-control-sm" required id="assetSelect">
                    <option value="">— Seleccionar activo disponible —</option>
                    @foreach($assets as $a)
                    <option value="{{ $a->id }}"
                            data-search="{{ strtolower($a->internal_code.' '.$a->brand.' '.$a->model) }}"
                            {{ old('asset_id')==$a->id?'selected':'' }}>
                        {{ $a->internal_code }} — {{ $a->brand }} {{ $a->model }} ({{ $a->type?->name }})
                    </option>
                    @endforeach
                </select>
                @error('asset_id')<small class="text-danger">{{ $message }}</small>@enderror
                @if($assets->isEmpty())
                <div class="alert alert-warning mt-2 py-2 mb-0">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    No hay activos TI disponibles en este momento.
                </div>
                @endif
            </div>
        </div>

        <div class="card card-outline card-primary mb-3">
            <div class="card-header py-2">
                <h6 class="mb-0 font-weight-bold"><i class="fas fa-user mr-1 text-primary"></i> Colaborador</h6>
            </div>
            <div class="card-body">
                <select name="collaborator_id" class="form-control form-control-sm" required id="collaboratorSelect">
                    <option value="">— Seleccionar colaborador —</option>
                    @foreach($collaborators as $c)
                    <option value="{{ $c->id }}" 
                        data-name="{{ $c->full_name }}"
                        data-doc="{{ $c->document }}"
                        data-position="{{ $c->position }}"
                        data-area="{{ $c->area }}"
                        data-branch="{{ $c->branch?->name }}"
                        data-modality="{{ $c->modalidad_trabajo }}"
                        {{ (string) old('collaborator_id', request('collaborator_id')) === (string) $c->id ? 'selected' : '' }}>
                        {{ $c->full_name }}{{ $c->position ? ' — '.$c->position : '' }}{{ $c->branch ? ' ('.$c->branch->name.')' : '' }}
                    </option>
                    @endforeach
                </select>
                @error('collaborator_id')<small class="text-danger">{{ $message }}</small>@enderror

                {{-- PANEL DINAMICO DE PERFIL --}}
                <div id="collaboratorInfo" class="d-none mt-3">
                    <div class="profile-card mb-0">
                        <div class="d-flex align-items-center gap-3 mb-3" style="gap: 1rem;">
                            <div class="avatar-mini" id="infoAvatar">--</div>
                            <div>
                                <span class="font-weight-bold text-dark" id="infoName" style="font-size:0.95rem;">-</span><br>
                                <span class="small text-muted"><i class="far fa-id-card mr-1"></i>CC: <span id="infoDoc">-</span></span>
                            </div>
                        </div>
                        
                        <div class="small">
                            <p class="mb-1 text-muted"><strong><i class="fas fa-briefcase mr-1 text-primary" style="width:16px;"></i> Cargo:</strong> <span id="infoPosition" class="text-dark font-weight-bold">-</span></p>
                            <p class="mb-1 text-muted"><strong><i class="fas fa-sitemap mr-1 text-primary" style="width:16px;"></i> Área:</strong> <span id="infoArea" class="text-dark">-</span></p>
                            <p class="mb-1 text-muted"><strong><i class="fas fa-map-marker-alt mr-1 text-primary" style="width:16px;"></i> Sede:</strong> <span id="infoBranch" class="text-dark">-</span></p>
                            <p class="mb-0 text-muted"><strong><i class="fas fa-laptop-house mr-1 text-primary" style="width:16px;"></i> Modalidad:</strong>
                                <span id="infoModality" class="badge">-</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-outline card-primary mb-3">
            <div class="card-header py-2">
                <h6 class="mb-0 font-weight-bold"><i class="fas fa-calendar mr-1 text-primary"></i> Fechas</h6>
            </div>
            <div class="card-body">
                <div class="form-group mb-2">
                    <label class="text-muted small mb-1">Fecha de préstamo <span class="text-danger">*</span></label>
                    <input type="date" name="start_date" class="form-control form-control-sm"
                           value="{{ old('start_date', date('Y-m-d')) }}" required>
                    @error('start_date')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group mb-2">
                    <label class="text-muted small mb-1">Fecha de devolución <span class="text-danger">*</span></label>
                    <input type="date" name="end_date" class="form-control form-control-sm"
                           value="{{ old('end_date') }}" required>
                    @error('end_date')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group mb-0">
                    <label class="text-muted small mb-1">Observaciones</label>
                    <textarea name="notes" rows="3" class="form-control form-control-sm"
                              placeholder="Motivo del préstamo, condiciones...">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        <button type="submit" class="btn-corp btn-corp-primary" style="width:100%;justify-content:center;">
            <i class="fas fa-check"></i> Registrar Préstamo
        </button>

        <div class="card mt-3 border-left-warning shadow-sm">
            <div class="card-body py-2 px-3">
                <small class="text-muted">
                    <i class="fas fa-info-circle mr-1 text-warning"></i>
                    Solo se muestran activos TI con estado <strong>Disponible</strong>.
                </small>
            </div>
        </div>
    </div>
</div>
</form>
@stop

@section('js')
<script>
document.getElementById('assetSearch').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    Array.from(document.getElementById('assetSelect').options).forEach(opt => {
        if (!opt.value) return;
        opt.hidden = !opt.dataset.search.includes(q);
    });
});

(function() {
    const collaboratorSelect = document.getElementById('collaboratorSelect');
    const collaboratorInfo = document.getElementById('collaboratorInfo');
    
    if (collaboratorSelect) {
        collaboratorSelect.addEventListener('change', function () {
            const opt = this.selectedOptions[0];
            if (!opt || !opt.value) {
                collaboratorInfo.classList.add('d-none');
                return;
            }

            collaboratorInfo.classList.remove('d-none');
            
            const full_name = opt.dataset.name || '-';
            document.getElementById('infoName').textContent = full_name;
            document.getElementById('infoDoc').textContent = opt.dataset.doc || '-';
            document.getElementById('infoPosition').textContent = opt.dataset.position || '-';
            document.getElementById('infoArea').textContent = opt.dataset.area || '-';
            document.getElementById('infoBranch').textContent = opt.dataset.branch || '-';

            const words = full_name.trim().split(' ');
            let initials = '';
            if (words.length >= 2) {
                initials = words[0].charAt(0) + words[1].charAt(0);
            } else {
                initials = words[0].substring(0, 2);
            }
            document.getElementById('infoAvatar').textContent = initials.toUpperCase();

            const mod = opt.dataset.modality || 'presencial';
            const modEl = document.getElementById('infoModality');
            const labels = { remoto: 'Remoto', hibrido: 'Hibrido', presencial: 'Presencial' };
            const classes = { remoto: 'badge-soft-info', hibrido: 'badge-soft-warning', presencial: 'badge-soft-success' };
            modEl.textContent = labels[mod] || mod;
            modEl.className = 'badge ' + (classes[mod] || 'badge-secondary');
        });

        if (collaboratorSelect.value) {
            collaboratorSelect.dispatchEvent(new Event('change'));
        }
    }

    // Auto-select asset from URL
    const urlParams = new URLSearchParams(window.location.search);
    const assetId = urlParams.get('asset_id');
    const assetSelect = document.getElementById('assetSelect');
    if (assetId && assetSelect) {
        assetSelect.value = assetId;
        assetSelect.dispatchEvent(new Event('change'));
    }
})();
</script>
@stop
