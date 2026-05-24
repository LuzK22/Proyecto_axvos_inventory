@extends('adminlte::page')
@section('title', 'Nuevo Préstamo — Otros Activos')

@section('css')
@include('partials._corp-styles')
<style>
    .avatar-mini {
        width: 44px;
        height: 44px;
        background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%);
        color: #ffffff;
        font-size: 0.95rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        box-shadow: 0 2px 4px rgba(124, 58, 237, 0.15);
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
        <li><a href="{{ route('assets.loans.hub') }}">Préstamos OTRO</a></li>
        <li class="active">Nuevo Préstamo</li>
    </ul>
    <a href="{{ route('assets.loans.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')
@include('partials._alerts')

<form method="POST" action="{{ route('assets.loans.store') }}">
@csrf
<div class="row">
    <div class="col-lg-7">

        {{-- Activo --}}
        <div class="card card-outline mb-3" style="border-color:#7c3aed;">
            <div class="card-header py-2">
                <h6 class="mb-0 font-weight-bold">
                    <i class="fas fa-box mr-1" style="color:#7c3aed;"></i> Activo a prestar
                </h6>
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
                    No hay activos de Otros disponibles en este momento.
                </div>
                @endif
            </div>
        </div>

        {{-- Tipo de destino --}}
        <div class="card card-outline mb-3" style="border-color:#7c3aed;">
            <div class="card-header py-2">
                <h6 class="mb-0 font-weight-bold">
                    <i class="fas fa-map-marker-alt mr-1" style="color:#7c3aed;"></i> Destino del préstamo
                </h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="text-muted small mb-1">Tipo de destino <span class="text-danger">*</span></label>
                    <div class="d-flex" style="gap:16px;">
                        <div class="custom-control custom-radio">
                            <input type="radio" id="dest_collaborator" name="destination_type"
                                   value="collaborator" class="custom-control-input"
                                   {{ old('destination_type', 'collaborator') === 'collaborator' ? 'checked' : '' }}>
                            <label class="custom-control-label" for="dest_collaborator">
                                <i class="fas fa-user mr-1"></i> Colaborador
                            </label>
                        </div>
                        <div class="custom-control custom-radio">
                            <input type="radio" id="dest_branch" name="destination_type"
                                   value="branch" class="custom-control-input"
                                   {{ old('destination_type') === 'branch' ? 'checked' : '' }}>
                            <label class="custom-control-label" for="dest_branch">
                                <i class="fas fa-building mr-1"></i> Sucursal
                            </label>
                        </div>
                    </div>
                    @error('destination_type')<small class="text-danger">{{ $message }}</small>@enderror
                </div>

                {{-- Selector colaborador --}}
                <div id="sectionCollaborator" class="destination-section">
                    <label class="text-muted small mb-1">Colaborador <span class="text-danger">*</span></label>
                    <select name="collaborator_id" class="form-control form-control-sm" id="collaboratorSelect">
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

                {{-- Selector sucursal --}}
                <div id="sectionBranch" class="destination-section" style="display:none;">
                    <label class="text-muted small mb-1">Sucursal destino <span class="text-danger">*</span></label>
                    <select name="destination_branch_id" class="form-control form-control-sm" id="branchSelect">
                        <option value="">— Seleccionar sucursal —</option>
                        @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ old('destination_branch_id')==$b->id?'selected':'' }}>
                            {{ $b->name }}
                        </option>
                        @endforeach
                    </select>
                    @error('destination_branch_id')<small class="text-danger">{{ $message }}</small>@enderror
                    <small class="text-muted mt-1 d-block">
                        <i class="fas fa-info-circle mr-1"></i>
                        El activo será registrado en préstamo a esta sucursal temporalmente.
                    </small>
                </div>
            </div>
        </div>

    </div>

    <div class="col-lg-5">
        {{-- Fechas y notas --}}
        <div class="card card-outline mb-3" style="border-color:#7c3aed;">
            <div class="card-header py-2">
                <h6 class="mb-0 font-weight-bold">
                    <i class="fas fa-calendar mr-1" style="color:#7c3aed;"></i> Fechas
                </h6>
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

        <div class="card mt-3" style="border-left:4px solid #7c3aed;">
            <div class="card-body py-2 px-3">
                <small class="text-muted">
                    <i class="fas fa-info-circle mr-1" style="color:#7c3aed;"></i>
                    Solo se muestran activos de <strong>Otros</strong> con estado <strong>Disponible</strong>.
                </small>
            </div>
        </div>

        <div class="card mt-2 border-left-warning shadow-sm">
            <div class="card-body py-2 px-3">
                <small class="text-muted">
                    <i class="fas fa-file-alt mr-1 text-warning"></i>
                    <strong>Acta opcional</strong> — la empresa puede configurar si los préstamos de otros activos generan acta automáticamente.
                </small>
            </div>
        </div>
    </div>
</div>
</form>
@stop

@section('js')
<script>
(function() {
    var radios = document.querySelectorAll('input[name="destination_type"]');
    var secCollaborator = document.getElementById('sectionCollaborator');
    var secBranch       = document.getElementById('sectionBranch');
    var collaboratorSel = document.getElementById('collaboratorSelect');
    var branchSel       = document.getElementById('branchSelect');

    function toggleDestination() {
        var val = document.querySelector('input[name="destination_type"]:checked')?.value;
        if (val === 'branch') {
            secCollaborator.style.display = 'none';
            secBranch.style.display       = 'block';
            collaboratorSel.removeAttribute('required');
            branchSel.setAttribute('required', 'required');
        } else {
            secCollaborator.style.display = 'block';
            secBranch.style.display       = 'none';
            branchSel.removeAttribute('required');
            collaboratorSel.setAttribute('required', 'required');
        }
    }

    radios.forEach(function(r) { r.addEventListener('change', toggleDestination); });
    toggleDestination();

    // Asset search filter
    document.getElementById('assetSearch').addEventListener('input', function() {
        var q = this.value.toLowerCase();
        Array.from(document.getElementById('assetSelect').options).forEach(function(opt) {
            if (!opt.value) return;
            opt.hidden = !opt.dataset.search.includes(q);
        });
    });

    const collaboratorInfo = document.getElementById('collaboratorInfo');
    
    if (collaboratorSel) {
        collaboratorSel.addEventListener('change', function () {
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

        if (collaboratorSel.value) {
            collaboratorSel.dispatchEvent(new Event('change'));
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
