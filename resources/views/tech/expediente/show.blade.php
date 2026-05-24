@extends('adminlte::page')

@section('title', 'Expediente TI — ' . $collaborator->full_name)

@section('css')
@include('partials._corp-styles')
<style>
    :root { --ti-theme:#2563eb; --ti-theme-soft:#eff6ff; }
    .avatar-circle {
        width:56px;height:56px;
        background:linear-gradient(135deg,var(--corp-primary) 0%,#1d4ed8 100%);
        color:#fff;font-size:1.35rem;font-weight:700;
        display:flex;align-items:center;justify-content:center;
        border-radius:50%;box-shadow:0 4px 8px rgba(15,76,129,.15);border:3px solid #fff;
    }
    .badge-soft { background:var(--corp-primary-soft);color:var(--corp-primary);border:1px solid #d0e7ff; }
    .badge-soft-success { background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0; }
    .badge-soft-info { background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd; }
    .badge-soft-warning { background:#fffbeb;color:#92400e;border:1px solid #fde68a; }
    .badge-soft-danger { background:#fef2f2;color:#991b1b;border:1px solid #fecaca; }
    .badge-soft-secondary { background:#f1f5f9;color:#475569;border:1px solid #cbd5e1; }
    .badge-soft,.badge-soft-success,.badge-soft-info,.badge-soft-warning,.badge-soft-danger,.badge-soft-secondary {
        padding:.2rem .55rem;font-weight:600;font-size:.72rem;border-radius:var(--corp-radius-sm);display:inline-flex;align-items:center;
    }
    
    /* Cronología Premium */
    .timeline-wrapper {
        position: relative;
        padding-left: 2rem;
    }
    .timeline-wrapper::before {
        content: '';
        position: absolute;
        left: 31px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: var(--corp-border);
    }
    .timeline-item-premium {
        position: relative;
        background: #ffffff;
        border: 1px solid var(--corp-border);
        border-radius: 0.5rem;
        padding: 1rem;
        margin-bottom: 1rem;
        transition: all 0.2s ease;
    }
    .timeline-item-premium:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
    }
    .timeline-badge-premium {
        position: absolute;
        left: -32px;
        top: 14px;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 0.7rem;
        z-index: 2;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        border: 2px solid #ffffff;
    }
    
    .gap-2 { gap: 0.5rem; }
    .gap-3 { gap: 0.75rem; }
</style>
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('tech.assignments.index') }}">Asignaciones TI</a></li>
        <li class="active">Expediente TI</li>
    </ul>
    <a href="{{ route('tech.assignments.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')
@include('partials._alerts')

@php
    $mod = $collaborator->modalidad_trabajo ?? 'presencial';
    $modClass = match($mod) { 
        'remoto' => 'badge-soft-info', 
        'hibrido' => 'badge-soft-warning', 
        default => 'badge-soft-success' 
    };
    $modLabel = match($mod) { 
        'remoto' => 'Remoto', 
        'hibrido' => 'Híbrido', 
        default => 'Presencial' 
    };
    
    // Iniciales
    $words = explode(' ', trim($collaborator->full_name));
    $initials = '';
    if (count($words) >= 2) {
        $initials = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    } else {
        $initials = strtoupper(substr($words[0] ?? 'C', 0, 2));
    }
@endphp

{{-- ─── EXPEDIENTE EXECUTIVE HERO HEADER ───────────────────────────────────── --}}
<div class="custom-card">
    <div class="card-body py-3">
        <div class="row align-items-center">
            <div class="col-md-7 d-flex align-items-center gap-3">
                <div class="avatar-circle">
                    {{ $initials }}
                </div>
                <div>
                    <h4 class="mb-1 font-weight-bold text-dark" style="font-size:1.25rem;">{{ $collaborator->full_name }}</h4>
                    <div class="text-muted small">
                        <strong><i class="fas fa-briefcase text-muted mr-1"></i></strong> {{ $collaborator->position ?? '—' }} 
                        @if($collaborator->area) · <strong><i class="fas fa-sitemap text-muted mr-1"></i></strong> {{ $collaborator->area }} @endif
                        @if($collaborator->branch) · <strong><i class="fas fa-map-marker-alt text-muted mr-1"></i></strong> {{ $collaborator->branch->name }} @endif
                    </div>
                </div>
            </div>
            
            <div class="col-md-5 mt-3 mt-md-0 d-flex justify-content-md-end align-items-center gap-3">
                <span class="badge {{ $modClass }} px-2 py-1.5 font-weight-bold" style="font-size:0.75rem;">
                    <i class="fas fa-laptop-house mr-1"></i>{{ $modLabel }}
                </span>
                <div class="border-left pl-3 text-center">
                    <div class="h3 font-weight-bold mb-0" style="color:var(--corp-primary);">{{ $activeItems->count() }}</div>
                    <div class="text-muted small font-weight-bold" style="font-size:0.7rem; text-transform:uppercase;">Activos TI</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ─── ACCIONES & LISTADO DE EQUIPOS ───────────────────────────────────────── --}}
<form id="expediente-form" method="GET" action="#">

<div class="custom-card">
    <div class="custom-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 1rem;">
            <i class="fas fa-desktop mr-2 text-primary"></i> Equipos de Tecnología en Posesión
        </h5>
        <div class="d-flex align-items-center gap-2">
            <button type="button" id="btn-toggle-det"
                    class="btn btn-xs btn-outline-secondary"
                    onclick="toggleDet()">
                <i class="fas fa-table mr-1"></i>
                <span id="lbl-det">Ver detalles</span>
            </button>
            <div class="custom-control custom-checkbox ml-2">
                <input type="checkbox" class="custom-control-input" id="select-all">
                <label class="custom-control-label font-weight-bold text-dark small" for="select-all" style="cursor:pointer; user-select:none;">Seleccionar todos</label>
            </div>
        </div>
    </div>

    {{-- BARRA DE OPERACIONES --}}
    <div class="bg-light p-3 border-bottom d-flex flex-wrap gap-2 align-items-center" id="action-bar" style="border-bottom-color:var(--corp-border) !important;">
        {{-- Generar acta con seleccionados --}}
        <button type="button"
                class="btn btn-sm btn-primary action-btn needs-selection btn-action"
                id="btn-acta-seleccionados"
                disabled
                onclick="submitAction('acta_seleccionados')">
            <i class="fas fa-file-signature mr-1"></i>
            Generar Acta con Seleccionados
            <span class="badge badge-light ml-1 selection-count" style="display:none;">0</span>
        </button>

        {{-- Generar acta consolidada --}}
        @if($activeItems->count() > 0)
        <button type="button"
                class="btn btn-sm btn-success btn-action"
                id="btn-acta-consolidada"
                onclick="submitAction('acta_consolidada')">
            <i class="fas fa-layer-group mr-1"></i>
            Acta Consolidada
            <span class="badge badge-light ml-1">{{ $activeItems->count() }}</span>
        </button>
        @endif

        <div class="border-left mx-1 d-none d-sm-block" style="height:28px; border-left-color:#cbd5e1 !important;"></div>

        {{-- Devolución parcial --}}
        <button type="button"
                class="btn btn-sm btn-warning action-btn needs-selection btn-action text-dark font-weight-bold"
                id="btn-devolucion-parcial"
                disabled
                onclick="submitAction('devolucion_parcial')">
            <i class="fas fa-undo mr-1"></i>
            Retornar Seleccionados
            <span class="badge badge-dark ml-1 selection-count" style="display:none;">0</span>
        </button>

        {{-- Devolución total --}}
        @if($activeItems->count() > 0)
        <button type="button"
                class="btn btn-sm btn-danger btn-action"
                id="btn-devolucion-total"
                onclick="submitAction('devolucion_total')">
            <i class="fas fa-sign-out-alt mr-1"></i>
            Retornar Todo
        </button>
        @endif
        
        {{-- Hint de Selección --}}
        <div id="selection-hint" class="badge badge-soft ml-auto" style="display:none;">
            <i class="fas fa-check-circle mr-1"></i>
            <span id="selection-hint-text"></span>
        </div>
    </div>

    {{-- LISTADO DE ACTIVOS --}}
    <div class="card-body p-0">
        @if($activeItems->isEmpty())
            <div class="text-center p-5 text-muted">
                <i class="fas fa-laptop-medical fa-3x mb-3 text-muted" style="opacity:0.5;"></i>
                <h6 class="font-weight-bold">Sin equipos asignados actualmente</h6>
                <p class="small text-muted mb-4">Este colaborador no posee ningún equipo físico TI asignado en este momento.</p>
                <a href="{{ route('tech.assignments.create', ['collaborator_id' => $collaborator->id]) }}" class="btn btn-primary btn-sm btn-action">
                    <i class="fas fa-plus mr-1"></i> Asignar primer equipo
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="assets-table">
                    <thead class="tbl-head">
                        <tr>
                            <th style="width:45px;" class="text-center">&nbsp;</th>
                            <th>Código</th>
                            <th>Tipo de Activo</th>
                            <th>Marca / Modelo</th>
                            <th>Serial</th>
                            <th class="col-det">Tag</th>
                            <th class="col-det">Cód. Fijo</th>
                            <th class="col-det">Propiedad</th>
                            <th class="col-det">Compra</th>
                            <th>Estado</th>
                            <th>Asignado</th>
                            <th>Acta</th>
                            <th class="text-right pr-4" style="width:100px;">Ficha</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activeItems as $item)
                        @php
                            $asset = $item->asset;
                            $assignment = $item->assignment;
                        @endphp
                        <tr class="asset-row" data-aa-id="{{ $item->id }}" data-asset-id="{{ $asset->id }}">
                            {{-- Checkbox --}}
                            <td class="text-center align-middle">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox"
                                           class="custom-control-input asset-checkbox"
                                           id="asset_{{ $item->id }}"
                                           name="assignment_asset_ids[]"
                                           value="{{ $item->id }}"
                                           data-asset-id="{{ $asset->id }}"
                                           data-assignment-id="{{ $assignment->id ?? '' }}">
                                    <label class="custom-control-label" for="asset_{{ $item->id }}" style="cursor:pointer;"></label>
                                </div>
                            </td>

                            {{-- Código --}}
                            <td class="align-middle font-weight-bold">
                                <span class="badge-soft">{{ $asset->internal_code }}</span>
                            </td>

                            {{-- Tipo --}}
                            <td class="align-middle">
                                <span class="badge badge-light border">
                                    {{ $asset->type?->name ?? '—' }}
                                </span>
                            </td>

                            {{-- Marca / Modelo --}}
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark">{{ $asset->brand ?? '—' }}</div>
                                <div class="text-muted small">{{ $asset->model ?? '' }}</div>
                            </td>

                            {{-- Serial --}}
                            <td class="align-middle">
                                <code>{{ $asset->serial ?? '—' }}</code>
                            </td>

                            {{-- Adicionales (Toggled) --}}
                            <td class="col-det align-middle text-muted small">
                                <code>{{ $asset->asset_tag ?? '—' }}</code>
                            </td>
                            <td class="col-det align-middle text-muted small">
                                <code>{{ $asset->fixed_asset_code ?? '—' }}</code>
                            </td>
                            <td class="col-det align-middle small">
                                <span class="badge badge-light border">
                                    {{ $asset->property_type ?? '—' }}
                                </span>
                            </td>
                            <td class="col-det align-middle small text-muted">
                                {{ $asset->purchase_value ? '$ '.number_format($asset->purchase_value, 0, ',', '.') : '—' }}
                            </td>

                            {{-- Estado --}}
                            <td class="align-middle">
                                @if($asset->status)
                                    <span class="badge" style="background:{{ $asset->status->color ?? '#6c757d' }}; color:#fff;">
                                        {{ $asset->status->name }}
                                    </span>
                                @else
                                    <span class="badge badge-secondary">—</span>
                                @endif
                            </td>

                            {{-- Fecha --}}
                            <td class="align-middle small text-muted">
                                {{ $item->assigned_at ? \Carbon\Carbon::parse($item->assigned_at)->format('d/m/Y') : '—' }}
                            </td>

                            {{-- Acta --}}
                            <td class="align-middle font-weight-bold">
                                @if($assignment)
                                    @php
                                        $acta = $assignment->actas
                                            ->where('asset_category', 'TI')
                                            ->where('status', '!=', \App\Models\Acta::STATUS_ANULADA)
                                            ->first();
                                    @endphp
                                    @if($acta)
                                        <a href="{{ route('actas.show', $acta) }}" class="badge badge-soft-info p-2 d-inline-flex align-items-center" style="gap:4px;" title="Ver Acta Digital de Entrega">
                                            <i class="fas fa-file-signature text-info"></i>
                                            <span>Acta #{{ $acta->acta_number }}</span>
                                        </a>
                                    @else
                                        @can('actas.manage')
                                            <form method="POST" action="{{ route('actas.generate', $assignment) }}" class="d-inline-block">
                                                @csrf
                                                <input type="hidden" name="category" value="TI">
                                                <button type="submit" class="btn btn-xs btn-outline-info font-weight-bold px-2 py-1" style="border-radius:4px; font-size:0.75rem;">
                                                    <i class="fas fa-file-signature mr-1"></i> Generar Acta
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('tech.assignments.show', $assignment) }}" class="text-secondary small">
                                                Asignación #{{ $assignment->id }}
                                            </a>
                                        @endcan
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            {{-- Ficha --}}
                            <td class="align-middle text-right pr-4">
                                <a href="{{ route('tech.assets.show', $asset) }}"
                                   class="btn btn-xs btn-outline-primary btn-action mr-1"
                                   title="Ver ciclo de vida y ficha técnica">
                                    <i class="fas fa-external-link-alt"></i> Ficha
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

</form>

{{-- ─── LÍNEA DE TIEMPO / CRONOLOGÍA ─────────────────────────────────────────── --}}
@if($timeline->isNotEmpty())
<div class="custom-card">
    <div class="custom-card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 1rem;">
            <i class="fas fa-stream mr-2 text-info"></i> Línea de Tiempo del Historial TI
        </h5>
        <span class="badge badge-soft font-weight-bold">{{ $timeline->count() }} eventos</span>
    </div>
    
    <div class="card-body p-4">
        <div class="timeline-wrapper">
            @foreach($timeline as $item)
            @php
                $isActive = is_null($item->returned_at);
                $dotColor = $isActive ? '#10b981' : '#64748b'; // Verde activo, gris devuelto
                $icon = $isActive ? 'fa-laptop' : 'fa-undo';
                $bgRow = $isActive ? '#ffffff' : '#f8fafc';
                $assignment = $item->assignment;
            @endphp
            <div class="timeline-item-premium" style="background: {{ $bgRow }};">
                {{-- Icono de evento --}}
                <div class="timeline-badge-premium" style="background: {{ $dotColor }};">
                    <i class="fas {{ $icon }}"></i>
                </div>
                
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <span class="badge-soft font-weight-bold mr-2">{{ $item->asset->internal_code }}</span>
                        <span class="text-dark font-weight-bold" style="font-size:0.9rem;">{{ $item->asset->type?->name ?? '—' }}</span>
                        <span class="text-muted small ml-1">· {{ $item->asset->brand }} {{ $item->asset->model }}</span>
                    </div>
                    
                    <div>
                        @if($isActive)
                            <span class="badge badge-soft-success font-weight-bold" style="font-size:0.7rem;"><i class="fas fa-check-circle mr-1"></i>En Posesión</span>
                        @else
                            <span class="badge badge-soft-secondary font-weight-bold" style="font-size:0.7rem;"><i class="fas fa-history mr-1"></i>Devuelto</span>
                        @endif
                    </div>
                </div>
                
                <div class="mt-2 text-muted small d-flex flex-wrap gap-3">
                    <span>
                        <i class="fas fa-arrow-alt-circle-right text-success mr-1"></i>
                        <strong>Entregado:</strong> {{ \Carbon\Carbon::parse($item->assigned_at)->format('d/m/Y') }}
                    </span>
                    @if(!$isActive)
                        <span>
                            <i class="fas fa-arrow-alt-circle-left text-danger mr-1"></i>
                            <strong>Devuelto:</strong> {{ \Carbon\Carbon::parse($item->returned_at)->format('d/m/Y') }}
                            @php
                                $dias = \Carbon\Carbon::parse($item->assigned_at)->diffInDays($item->returned_at);
                            @endphp
                            <span class="text-dark font-weight-bold">({{ $dias }} día{{ $dias !== 1 ? 's' : '' }} en uso)</span>
                        </span>
                    @else
                        @php
                            $dias = \Carbon\Carbon::parse($item->assigned_at)->diffInDays(now());
                        @endphp
                        <span class="text-dark font-weight-bold">
                            <i class="far fa-clock text-primary mr-1"></i>Hace {{ $dias }} día{{ $dias !== 1 ? 's' : '' }}
                        </span>
                    @endif

                    @if($assignment)
                        @php
                            $acta = $assignment->actas
                                ->where('asset_category', 'TI')
                                ->where('status', '!=', \App\Models\Acta::STATUS_ANULADA)
                                ->first();
                        @endphp
                        <span>
                            <i class="fas fa-clipboard-list text-muted mr-1"></i>
                            <a href="{{ route('tech.assignments.show', $assignment) }}" class="text-secondary font-weight-bold text-decoration-none">
                                Asignación #{{ $assignment->id }}
                            </a>
                        </span>
                        @if($acta)
                            <span>
                                <i class="fas fa-file-signature text-info mr-1"></i>
                                <a href="{{ route('actas.show', $acta) }}" class="text-info font-weight-bold text-decoration-none" title="Ver Acta Digital">
                                    Acta #{{ $acta->acta_number }}
                                </a>
                            </span>
                        @endif
                    @endif
                </div>
                
                @if($item->return_notes)
                    <div class="mt-2 p-2 bg-light rounded text-muted small border-left" style="border-left-width: 3px !important; border-left-color: #cbd5e1 !important; font-style: italic;">
                        <i class="far fa-comment-alt mr-1"></i>Notas de retorno: "{{ $item->return_notes }}"
                    </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- ─── MODAL: CONFIRMAR OPERACIÓN ─────────────────────────────────────────── --}}
<div class="modal fade" id="modal-confirmar-accion" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0" style="border-radius:0.75rem; overflow:hidden;">
            <div class="modal-header bg-white py-3 border-bottom">
                <h5 class="modal-title font-weight-bold text-dark" id="modal-titulo"><i class="fas fa-question-circle text-primary mr-1"></i> Confirmar acción</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4" id="modal-body-text" style="font-size:0.95rem;"></div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-action" data-dismiss="modal">Cancelar</button>
                
                <form method="POST" id="modal-form-acta" action="" style="display:none;">
                    @csrf
                    <input type="hidden" name="tipo" id="form-tipo">
                    <div id="form-aa-inputs"></div>
                    <button type="submit" class="btn btn-primary btn-action" id="modal-submit-btn">Confirmar</button>
                </form>
                <a href="#" class="btn btn-warning btn-action text-dark font-weight-bold" id="modal-return-btn" style="display:none;">Continuar devolución</a>
            </div>
        </div>
    </div>
</div>

{{-- ─── MODAL: POST-ASIGNACIÓN (POST ASISTENTE) ─────────────────────────────────── --}}
@if($mostrarModal && $newAssignmentId)
<div class="modal fade" id="modal-post-asignacion" tabindex="-1" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0" style="border-radius:0.75rem; overflow:hidden;">
            <div class="modal-header text-white py-3" style="background:var(--corp-primary); border-bottom:0;">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-check-circle mr-2 text-success"></i>
                    Asignación Registrada con Éxito
                </h5>
            </div>
            <div class="modal-body p-4">
                <p class="mb-4 text-muted">¿Qué acción deseas realizar con los activos recién asignados en AXVOS?</p>
                <div class="list-group">
                    {{-- Opción 1 --}}
                    <button type="button"
                            class="list-group-item list-group-item-action d-flex align-items-center mb-2 border rounded p-3"
                            onclick="generarActaPostAsignacion('nuevos')"
                            style="transition:all 0.2s ease;">
                        <i class="fas fa-file-signature text-primary fa-lg mr-3" style="font-size:1.5rem;"></i>
                        <div>
                            <div class="font-weight-bold text-dark">Generar Acta solo de los Activos Nuevos</div>
                            <small class="text-muted">Solo incluye los activos entregados en esta última transacción.</small>
                        </div>
                    </button>
                    {{-- Opción 2 --}}
                    <button type="button"
                            class="list-group-item list-group-item-action d-flex align-items-center mb-2 border rounded p-3"
                            onclick="generarActaPostAsignacion('consolidada')"
                            style="transition:all 0.2s ease;">
                        <i class="fas fa-layer-group text-success fa-lg mr-3" style="font-size:1.5rem;"></i>
                        <div>
                            <div class="font-weight-bold text-dark">Generar Acta Consolidada de todos sus Activos</div>
                            <small class="text-muted">Un solo documento formal con la totalidad de los equipos asignados ({{ $activeItems->count() }} en total).</small>
                        </div>
                    </button>
                    {{-- Opción 3 --}}
                    <button type="button"
                            class="list-group-item list-group-item-action d-flex align-items-center text-muted border rounded p-3"
                            data-dismiss="modal"
                            style="transition:all 0.2s ease;">
                        <i class="fas fa-clock fa-lg mr-3" style="font-size:1.5rem;"></i>
                        <div>
                            <div class="font-weight-bold">No generar acta por ahora</div>
                            <small class="text-muted">Continuar gestionando el inventario del colaborador.</small>
                        </div>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<form method="POST" id="form-post-asignacion"
      action="{{ route('tech.expediente.acta', $collaborator) }}"
      style="display:none;">
    @csrf
    <input type="hidden" name="tipo" id="post-tipo" value="">
    <input type="hidden" name="nuevo_assignment_id" value="{{ $newAssignmentId }}">
    <div id="post-aa-inputs"></div>
</form>
@endif

@stop

@section('js')
<script>
(function () {
    'use strict';

    const ROUTE_ACTA    = @json(route('tech.expediente.acta', $collaborator));
    const ROUTE_RETURN  = @json(route('tech.expediente.return', $collaborator));

    const selectAll       = document.getElementById('select-all');
    const checkboxes      = document.querySelectorAll('.asset-checkbox');
    const actionBtns      = document.querySelectorAll('.needs-selection');
    const selectionCounts = document.querySelectorAll('.selection-count');
    const hint            = document.getElementById('selection-hint');
    const hintText        = document.getElementById('selection-hint-text');
    const rows            = document.querySelectorAll('.asset-row');

    selectAll.addEventListener('change', function () {
        checkboxes.forEach(cb => { cb.checked = this.checked; });
        updateUI();
    });

    checkboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            updateUI();
            selectAll.checked = [...checkboxes].every(c => c.checked);
            selectAll.indeterminate = !selectAll.checked && [...checkboxes].some(c => c.checked);
        });
    });

    function updateUI() {
        const selected = getSelectedIds();
        const count    = selected.length;

        rows.forEach(row => {
            const cb = row.querySelector('.asset-checkbox');
            row.classList.toggle('table-primary', cb && cb.checked);
        });

        actionBtns.forEach(btn => { btn.disabled = count === 0; });

        selectionCounts.forEach(badge => {
            badge.textContent = count;
            badge.style.display = count > 0 ? 'inline-block' : 'none';
        });

        if (count > 0) {
            hint.style.display = 'block';
            hintText.textContent = count + ' seleccionado' + (count > 1 ? 's' : '');
        } else {
            hint.style.display = 'none';
        }
    }

    function getSelectedIds() {
        return [...checkboxes]
            .filter(cb => cb.checked)
            .map(cb => cb.value);
    }

    // Click en la fila completa
    rows.forEach(row => {
        row.addEventListener('click', function(e) {
            if (e.target.type !== 'checkbox' && !e.target.closest('a')) {
                const cb = row.querySelector('.asset-checkbox');
                if (cb) {
                    cb.checked = !cb.checked;
                    cb.dispatchEvent(new Event('change'));
                }
            }
        });
    });

    const modalEl       = document.getElementById('modal-confirmar-accion');
    const modalTitulo   = document.getElementById('modal-titulo');
    const modalBody     = document.getElementById('modal-body-text');
    const modalFormActa = document.getElementById('modal-form-acta');
    const formTipo      = document.getElementById('form-tipo');
    const formAaInputs  = document.getElementById('form-aa-inputs');
    const modalSubmitBtn = document.getElementById('modal-submit-btn');
    const modalReturnBtn = document.getElementById('modal-return-btn');

    window.submitAction = function (action) {
        const aaIds    = getSelectedIds();
        const allAaIds = [...checkboxes].map(cb => cb.value);

        modalFormActa.style.display = 'none';
        modalReturnBtn.style.display = 'none';

        switch (action) {
            case 'acta_seleccionados': {
                if (aaIds.length === 0) return;
                modalTitulo.innerHTML = '<i class="fas fa-file-signature text-primary mr-2"></i> Generar Acta Personalizada';
                modalBody.innerHTML =
                    '<p>Se generará un acta de entrega formal incluyendo los <strong>' + aaIds.length +
                    ' activo' + (aaIds.length > 1 ? 's' : '') + '</strong> que acabas de seleccionar.</p>' +
                    '<div class="alert alert-light border small text-muted mb-0"><i class="fas fa-info-circle mr-1"></i>Los activos no seleccionados no se verán afectados y quedarán pendientes para futuras actas.</div>';

                modalFormActa.action = ROUTE_ACTA;
                formTipo.value       = 'seleccionados';
                formAaInputs.innerHTML = aaIds
                    .map(id => '<input type="hidden" name="aa_ids[]" value="' + id + '">')
                    .join('');
                modalSubmitBtn.className = 'btn btn-primary btn-action';
                modalSubmitBtn.textContent = 'Confirmar y Generar';
                modalFormActa.style.display = 'inline-block';
                break;
            }

            case 'acta_consolidada': {
                modalTitulo.innerHTML = '<i class="fas fa-layer-group text-success mr-2"></i> Generar Acta Consolidada';
                modalBody.innerHTML =
                    '<p>Se generará un <strong>acta de entrega unificada</strong> con la totalidad de los equipos de tecnología activos ' +
                    'en posesión del colaborador (<strong>' + allAaIds.length + ' activo' + (allAaIds.length > 1 ? 's' : '') + '</strong>).</p>' +
                    '<div class="alert alert-light border small text-muted mb-0"><i class="fas fa-info-circle mr-1"></i>Ideal para auditar y renovar las firmas completas del empleado en un solo folio.</div>';

                modalFormActa.action   = ROUTE_ACTA;
                formTipo.value         = 'consolidada';
                formAaInputs.innerHTML = '';
                modalSubmitBtn.className = 'btn btn-success btn-action';
                modalSubmitBtn.textContent = 'Generar Acta Consolidada';
                modalFormActa.style.display = 'inline-block';
                break;
            }

            case 'devolucion_parcial': {
                if (aaIds.length === 0) return;
                modalTitulo.innerHTML = '<i class="fas fa-undo text-warning mr-2"></i> Retorno Parcial de Activos';
                modalBody.innerHTML =
                    '<p>¿Estás seguro de registrar la devolución de los <strong>' + aaIds.length +
                    ' activo' + (aaIds.length > 1 ? 's' : '') + '</strong> seleccionados?</p>' +
                    '<p class="small text-muted mb-0">Pasarás al asistente de retorno para registrar las observaciones y estado físico final del equipo.</p>';

                modalReturnBtn.href = ROUTE_RETURN + '?tipo=parcial&aa_ids=' + aaIds.join(',');
                modalReturnBtn.className = 'btn btn-warning btn-action text-dark font-weight-bold';
                modalReturnBtn.textContent = 'Continuar al Retorno';
                modalReturnBtn.style.display = 'inline-block';
                break;
            }

            case 'devolucion_total': {
                modalTitulo.innerHTML = '<i class="fas fa-sign-out-alt text-danger mr-2"></i> Retorno Total de Activos';
                modalBody.innerHTML =
                    '<p>¿Estás seguro de liberar y registrar la devolución de <strong>todos los activos TI</strong> (<strong>' + allAaIds.length + ' en total</strong>)?</p>' +
                    '<div class="alert alert-danger border-0 small text-danger p-2" style="background:#fef2f2;"><i class="fas fa-exclamation-triangle mr-1"></i>Esta acción desvinculará permanentemente todos los activos en posesión de este empleado.</div>';

                modalReturnBtn.href = ROUTE_RETURN + '?tipo=total';
                modalReturnBtn.className = 'btn btn-danger btn-action';
                modalReturnBtn.textContent = 'Confirmar Devolución Total';
                modalReturnBtn.style.display = 'inline-block';
                break;
            }

            default: return;
        }

        $(modalEl).modal('show');
    };

    window.generarActaPostAsignacion = function (tipo) {
        const formPost = document.getElementById('form-post-asignacion');
        if (!formPost) return;

        const postTipo      = document.getElementById('post-tipo');
        const postAaInputs  = document.getElementById('post-aa-inputs');

        if (tipo === 'consolidada') {
            postTipo.value         = 'consolidada';
            postAaInputs.innerHTML = '';
            formPost.submit();
            return;
        }

        const newAssignmentId = formPost.querySelector('[name="nuevo_assignment_id"]')?.value;
        if (!newAssignmentId) return;

        const nuevosCbs = [...checkboxes].filter(cb =>
            cb.dataset.assignmentId === String(newAssignmentId)
        );

        if (nuevosCbs.length === 0) {
            postTipo.value         = 'consolidada';
            postAaInputs.innerHTML = '';
        } else {
            postTipo.value = 'seleccionados';
            postAaInputs.innerHTML = nuevosCbs
                .map(cb => '<input type="hidden" name="aa_ids[]" value="' + cb.value + '">')
                .join('');
        }

        formPost.submit();
    };

    @if($mostrarModal && $newAssignmentId)
    $(document).ready(function () {
        $('#modal-post-asignacion').modal('show');
    });
    @endif

})();

(function () {
    var LS_KEY = 'axvos_det_ti_exp';
    var shown  = localStorage.getItem(LS_KEY) === '1';

    function applyDet() {
        document.querySelectorAll('.col-det').forEach(function (el) {
            el.style.display = shown ? '' : 'none';
        });
        var lbl = document.getElementById('lbl-det');
        var btn = document.getElementById('btn-toggle-det');
        if (lbl) lbl.textContent = shown ? 'Ocultar detalles' : 'Ver detalles';
        if (btn) {
            btn.classList.toggle('btn-secondary',         shown);
            btn.classList.toggle('btn-outline-secondary', !shown);
        }
    }

    window.toggleDet = function () {
        shown = !shown;
        localStorage.setItem(LS_KEY, shown ? '1' : '0');
        applyDet();
    };

    document.addEventListener('DOMContentLoaded', applyDet);
})();
</script>
@stop
