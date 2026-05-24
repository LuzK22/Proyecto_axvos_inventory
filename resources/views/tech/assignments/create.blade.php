@extends('adminlte::page')

@section('title', 'Nueva Asignación TI')

@section('css')
@include('partials._corp-styles')
<style>
    :root {
        --ti-theme: #2563eb;
        --ti-theme-soft: #eff6ff;
    }
    
    .avatar-mini {
        width: 44px; height: 44px;
        background: linear-gradient(135deg, var(--corp-primary) 0%, #1d4ed8 100%);
        color: #fff; font-size: .95rem; font-weight: 700;
        display: flex; align-items: center; justify-content: center;
        border-radius: 50%; flex-shrink: 0;
        box-shadow: 0 2px 4px rgba(15,76,129,.15);
    }
    .profile-card {
        background: var(--corp-bg);
        border: 1px solid var(--corp-border);
        border-radius: var(--corp-radius-sm);
        padding: 1rem;
    }

    .asset-row { cursor: pointer; transition: background .15s; }
    .asset-row:hover { background: var(--corp-primary-soft) !important; }
    .asset-row.selected-active { background: #f0f7ff !important; }
    .badge-soft { background:var(--corp-primary-soft);color:var(--corp-primary);border:1px solid #d0e7ff; }
    .badge-soft-success { background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0; }
    .badge-soft-info { background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd; }
    .badge-soft-warning { background:#fffbeb;color:#92400e;border:1px solid #fde68a; }
    .badge-soft, .badge-soft-success, .badge-soft-info, .badge-soft-warning {
        padding:.2rem .55rem;font-weight:600;font-size:.72rem;border-radius:var(--corp-radius-sm);display:inline-flex;align-items:center;
    }
    .sticky-thead th { position:sticky;top:0;z-index:10;box-shadow:0 1px 0 var(--corp-border); }
</style>
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('tech.assignments.index') }}">Asignaciones TI</a></li>
        <li class="active">Nueva Asignación</li>
    </ul>
    <a href="{{ route('tech.assignments.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')
@if($errors->any())
    <div class="alert alert-danger shadow-sm border-0" style="border-radius:0.5rem;">
        <ul class="mb-0">
            @foreach($errors->all() as $e) <li><i class="fas fa-exclamation-circle mr-1"></i> {{ $e }}</li> @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('tech.assignments.store') }}" id="assignmentForm">
@csrf

<div class="row">
    {{-- COLUMNA DE DATOS DEL COLABORADOR --}}
    <div class="col-md-5">
        <div class="custom-card">
            <div class="custom-card-header">
                <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 1rem;">
                    <i class="fas fa-user mr-1 text-primary"></i> 1. Datos de Destinatario
                </h5>
            </div>
            <div class="card-body">
                <div class="form-group mb-3">
                    <label>Buscar Colaborador <span class="text-danger">*</span></label>
                    <div class="input-group mb-2">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                        </div>
                        <input type="text" id="collaboratorSearch" class="form-control"
                               placeholder="Filtrar por nombre o apellido...">
                    </div>
                    <select name="collaborator_id" id="collaborator_id" class="form-control" required>
                        <option value="">Seleccione un colaborador...</option>
                        @foreach($collaborators as $c)
                            <option value="{{ $c->id }}"
                                data-modality="{{ $c->modalidad_trabajo }}"
                                data-name="{{ $c->full_name }}"
                                data-doc="{{ $c->document }}"
                                data-position="{{ $c->position }}"
                                data-area="{{ $c->area }}"
                                data-branch="{{ $c->branch?->name }}"
                                {{ (string) old('collaborator_id', request('collaborator_id')) === (string) $c->id ? 'selected' : '' }}>
                                {{ $c->full_name }} (CC {{ $c->document }})
                            </option>
                        @endforeach
                    </select>
                    @error('collaborator_id')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                {{-- PANEL DINAMICO DE PERFIL --}}
                <div id="collaboratorInfo" class="d-none mb-3">
                    <div class="profile-card mb-3">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="avatar-mini" id="infoAvatar">
                                --
                            </div>
                            <div>
                                <span class="font-weight-bold text-dark" id="infoName" style="font-size:0.95rem;">-</span><br>
                                <span class="small text-muted" id="infoDocWrapper"><i class="far fa-id-card mr-1"></i>CC: <span id="infoDoc">-</span></span>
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
                    
                    {{-- ALERTAS RECOMENDADAS --}}
                    <div id="remoteAlert" class="alert alert-warning border-0 shadow-sm d-none mb-3" style="border-radius:0.5rem; background:#fffbeb; color:#92400e; border-left:4px solid #f59e0b !important;">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <strong>Sugerencia de Entrega:</strong> Para colaboradores remotos, se sugiere entregar portátil, cargador original y diadema.
                    </div>
                    
                    {{-- SUGERENCIA DE PLANTILLA DE CARGO --}}
                    <div id="templateSuggestion" class="alert alert-light border shadow-sm d-none mb-0" style="border-radius:0.5rem; background:#ffffff;">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong style="color:var(--corp-primary);"><i class="fas fa-layer-group mr-1"></i> Plantilla recomendada</strong>
                                <div id="templateName" class="small font-weight-bold mt-1 text-dark"></div>
                                <div id="templateItems" class="small text-muted" style="font-size:0.75rem;"></div>
                            </div>
                            <span id="templateBadge" class="badge badge-soft">Plantilla</span>
                        </div>
                    </div>
                </div>

                {{-- DESTINO DE LA ASIGNACION --}}
                <div class="form-group mb-3">
                    <label>Entorno / Destino <span class="text-danger">*</span></label>
                    <select name="destination_type" id="destination_type" class="form-control mb-2" required>
                        <option value="collaborator" {{ old('destination_type', 'collaborator') === 'collaborator' ? 'selected' : '' }}>Colaborador (Uso Personal)</option>
                        <option value="jefe" {{ old('destination_type') === 'jefe' ? 'selected' : '' }}>Jefe / Responsable (Uso de su equipo)</option>
                        <option value="area" {{ old('destination_type') === 'area' ? 'selected' : '' }}>Área Compartida</option>
                        <option value="pool" {{ old('destination_type') === 'pool' ? 'selected' : '' }}>Pool Compartido</option>
                    </select>
                    <select name="area_id" id="area_id" class="form-control d-none">
                        <option value="">Seleccione área...</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ (string) old('area_id') === (string) $area->id ? 'selected' : '' }}>
                                {{ $area->name }}{{ $area->branch ? ' - ' . $area->branch->name : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('destination_type')
                        <small class="text-danger d-block">{{ $message }}</small>
                    @enderror
                    @error('area_id')
                        <small class="text-danger d-block">{{ $message }}</small>
                    @enderror
                </div>

                {{-- FECHA --}}
                <div class="form-group mb-3">
                    <label>Fecha de Asignación <span class="text-danger">*</span></label>
                    <input type="date" name="assignment_date" class="form-control"
                           value="{{ old('assignment_date', date('Y-m-d')) }}" required>
                    @error('assignment_date')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                {{-- OBSERVACIONES --}}
                <div class="form-group mb-0">
                    <label>Observaciones del Acta</label>
                    <textarea name="notes" class="form-control" rows="3"
                              placeholder="Estado estético, seriales adicionales, accesorios incluidos...">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>
    </div>

    {{-- COLUMNA DE SELECCIONAR ACTIVOS TI --}}
    <div class="col-md-7">
        <div class="custom-card">
            <div class="custom-card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 1rem;">
                    <i class="fas fa-laptop mr-1 text-primary"></i> 2. Seleccionar Equipos TI
                </h5>
                <span class="badge badge-soft-success font-weight-bold" id="selectedCount">0 seleccionados</span>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6 mb-2 mb-md-0">
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                            </div>
                            <input type="text" id="assetSearch" class="form-control"
                                   placeholder="Filtrar por código, marca, serial...">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <select id="assetSubcategoryFilter" class="form-control form-control-sm">
                            <option value="">Todas las subcategorías</option>
                            @foreach($availableAssets->pluck('type.subcategory')->filter()->unique()->sort()->values() as $sub)
                                <option value="{{ strtolower($sub) }}">{{ $sub }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @error('asset_ids')
                    <div class="alert alert-danger py-2" style="border-radius:0.375rem;">
                        <i class="fas fa-exclamation-circle mr-1"></i> {{ $message }}
                    </div>
                @enderror

                @if($availableAssets->isEmpty())
                    <div class="text-center text-muted p-5">
                        <i class="fas fa-laptop-medical fa-3x mb-3 text-muted" style="opacity: 0.5;"></i>
                        <h6 class="font-weight-bold">No hay equipos disponibles</h6>
                        <p class="small text-muted mb-0">Todos los equipos de TI registrados están actualmente asignados o en mantenimiento.</p>
                    </div>
                @else
                    <div class="table-responsive border rounded" style="max-height:380px; overflow-y:auto; border-radius:0.5rem !important;">
                        <table class="table table-hover mb-0" id="assetsTable">
                            <thead class="tbl-head sticky-thead">
                                <tr>
                                    <th width="40"><input type="checkbox" id="selectAll" title="Seleccionar todos"></th>
                                    <th>Código</th>
                                    <th>Tipo de Activo</th>
                                    <th>Marca / Modelo</th>
                                    <th>Serial</th>
                                    <th>Sucursal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($availableAssets as $asset)
                                    <tr class="asset-row" data-subcategory="{{ strtolower($asset->type?->subcategory ?? '') }}">
                                        <td>
                                            <input type="checkbox" name="asset_ids[]" value="{{ $asset->id }}"
                                                   class="asset-checkbox"
                                                   {{ in_array($asset->id, (array) old('asset_ids', [])) ? 'checked' : '' }}>
                                        </td>
                                        <td class="font-weight-bold"><span class="badge-soft">{{ $asset->internal_code }}</span></td>
                                        <td>
                                            <span class="font-weight-bold text-dark">{{ $asset->type?->name }}</span>
                                            @if($asset->type?->subcategory)
                                                <br><small class="text-muted">{{ $asset->type->subcategory }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $asset->brand }} {{ $asset->model }}</td>
                                        <td><code>{{ $asset->serial }}</code></td>
                                        <td><small class="text-muted"><i class="fas fa-map-marker-alt text-muted mr-1"></i>{{ $asset->branch?->name }}</small></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- PIE DE FORMULARIO --}}
<div class="custom-card mb-4">
    <div class="card-body py-3 d-flex justify-content-end align-items-center gap-2">
        <a href="{{ route('tech.assignments.index') }}" class="btn btn-secondary mr-2 btn-action">
            <i class="fas fa-times mr-1"></i> Cancelar
        </a>
        <button type="submit" class="btn btn-primary btn-action" id="submitBtn" disabled>
            <i class="fas fa-file-signature mr-1"></i> Confirmar y Generar Acta
        </button>
    </div>
</div>
</form>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const collaboratorSelect = document.getElementById('collaborator_id');
    const collaboratorSearch = document.getElementById('collaboratorSearch');
    const collaboratorInfo = document.getElementById('collaboratorInfo');
    const remoteAlert = document.getElementById('remoteAlert');
    const templateSuggestion = document.getElementById('templateSuggestion');
    const templateName = document.getElementById('templateName');
    const templateItems = document.getElementById('templateItems');
    const submitBtn = document.getElementById('submitBtn');
    const checkboxes = document.querySelectorAll('.asset-checkbox');
    const selectedCount = document.getElementById('selectedCount');
    const selectAll = document.getElementById('selectAll');
    const assetSearch = document.getElementById('assetSearch');
    const assetSubcategoryFilter = document.getElementById('assetSubcategoryFilter');
    const templateTypeId = {{ $modalityAssignmentType?->id ?? 'null' }};
    const destinationType = document.getElementById('destination_type');
    const areaSelect = document.getElementById('area_id');

    function syncDestinationFields() {
        const requiresArea = ['area', 'pool'].includes(destinationType.value);
        areaSelect.classList.toggle('d-none', !requiresArea);
        areaSelect.required = requiresArea;
        if (!requiresArea) areaSelect.value = '';
    }

    function updateSubmit() {
        const checked = document.querySelectorAll('.asset-checkbox:checked').length;
        selectedCount.textContent = checked + ' seleccionado(s)';
        submitBtn.disabled = !(checked > 0 && collaboratorSelect.value);
        
        // Colorear filas seleccionadas para experiencia premium
        document.querySelectorAll('.asset-row').forEach(row => {
            const cb = row.querySelector('.asset-checkbox');
            if (cb && cb.checked) {
                row.classList.add('selected-active');
            } else {
                row.classList.remove('selected-active');
            }
        });
    }

    async function loadTemplateByModality(modality) {
        if (!templateTypeId || !modality) {
            templateSuggestion.classList.add('d-none');
            return;
        }
        const url = `{{ route('api.assignment-templates.for-value') }}?type_id=${templateTypeId}&value=${encodeURIComponent(modality)}`;
        try {
            const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!response.ok) {
                templateSuggestion.classList.add('d-none');
                return;
            }
            const data = await response.json();
            if (!data || !Array.isArray(data.items) || data.items.length === 0) {
                templateSuggestion.classList.add('d-none');
                return;
            }

            templateName.textContent = data.name;
            const resumen = data.items.map(i => `${i.quantity}x ${i.asset_type_name}`).join(', ');
            templateItems.textContent = resumen;
            templateSuggestion.classList.remove('d-none');
        } catch (e) {
            templateSuggestion.classList.add('d-none');
        }
    }

    collaboratorSelect.addEventListener('change', function () {
        const opt = this.selectedOptions[0];
        if (!opt || !opt.value) {
            collaboratorInfo.classList.add('d-none');
            templateSuggestion.classList.add('d-none');
            updateSubmit();
            return;
        }

        collaboratorInfo.classList.remove('d-none');
        
        const full_name = opt.dataset.name || '-';
        document.getElementById('infoName').textContent = full_name;
        document.getElementById('infoDoc').textContent = opt.dataset.doc || '-';
        document.getElementById('infoPosition').textContent = opt.dataset.position || '-';
        document.getElementById('infoArea').textContent = opt.dataset.area || '-';
        document.getElementById('infoBranch').textContent = opt.dataset.branch || '-';

        // Generar Iniciales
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

        remoteAlert.classList.toggle('d-none', mod !== 'remoto');
        loadTemplateByModality(mod);
        updateSubmit();
    });

    collaboratorSearch.addEventListener('input', function () {
        const val = this.value.toLowerCase().trim();
        const opts = Array.from(collaboratorSelect.options);
        opts.forEach((opt, idx) => {
            if (idx === 0) return;
            const match = opt.text.toLowerCase().includes(val);
            opt.style.display = match ? '' : 'none';
            opt.hidden = !match;
        });
        const visible = opts.filter((o, i) => i > 0 && !o.hidden);
        if (visible.length === 1 && val.length >= 3) {
            collaboratorSelect.value = visible[0].value;
            collaboratorSelect.dispatchEvent(new Event('change'));
        } else if (val === '') {
            collaboratorSelect.value = '';
            collaboratorInfo.classList.add('d-none');
            updateSubmit();
        }
    });

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateSubmit);
        
        // Agregar click a la fila completa para comodidad de selección
        const row = cb.closest('tr');
        if (row) {
            row.addEventListener('click', function(e) {
                if (e.target.type !== 'checkbox') {
                    cb.checked = !cb.checked;
                    cb.dispatchEvent(new Event('change'));
                }
            });
        }
    });

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.asset-row:not([style*="display:none"]) .asset-checkbox')
                .forEach(cb => cb.checked = this.checked);
            updateSubmit();
        });
    }

    function applyAssetFilters() {
        const text = (assetSearch?.value || '').toLowerCase();
        const sub = (assetSubcategoryFilter?.value || '').toLowerCase();
        document.querySelectorAll('.asset-row').forEach(row => {
            const matchesText = row.textContent.toLowerCase().includes(text);
            const rowSub = (row.dataset.subcategory || '').toLowerCase();
            const matchesSub = !sub || rowSub === sub;
            row.style.display = (matchesText && matchesSub) ? '' : 'none';
        });
    }

    if (assetSearch) {
        assetSearch.addEventListener('input', applyAssetFilters);
    }
    if (assetSubcategoryFilter) {
        assetSubcategoryFilter.addEventListener('change', applyAssetFilters);
    }

    if (destinationType) {
        destinationType.addEventListener('change', syncDestinationFields);
        syncDestinationFields();
    }

    updateSubmit();
    if (collaboratorSelect.value) {
        collaboratorSelect.dispatchEvent(new Event('change'));
    }
});
</script>
@stop
