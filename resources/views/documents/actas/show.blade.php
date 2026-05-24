@extends('adminlte::page')

@section('title', $acta->acta_number)

@section('css')
@include('partials._corp-styles')
<style>
.card { border-radius: 10px; }
.table th { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; }
</style>
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('documents.hub') }}">Documentación</a></li>
        <li><a href="{{ route('actas.index') }}">Actas</a></li>
        <li class="active">{{ $acta->acta_number }}</li>
    </ul>
    <a href="{{ route('actas.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')

@include('partials._alerts')
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show py-2">
        <i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
@endif

@php
    $showTechColumns = $acta->hasTechAssets();
    // Soportar actas consolidadas, clásicas y de préstamo (loan_id sin assignment)
    $isConsolidated  = $acta->isConsolidated();
    $isLoanActa      = $acta->loan_id && $acta->assignment_id === null;

    if ($isConsolidated) {
        $recipient     = $acta->collaborator ?? null;
        $recipientName = $acta->collaborator?->full_name ?? $acta->assignment?->recipient_name ?? '—';
    } elseif ($isLoanActa) {
        $recipient     = $acta->loan?->collaborator ?? null;
        $recipientName = $acta->loan?->collaborator?->full_name
            ?? $acta->loan?->destinationBranch?->name
            ?? '—';
    } else {
        $recipient     = $acta->assignment?->collaborator ?? null;
        $recipientName = $acta->assignment?->recipient_name ?? '—';
    }

    $destLabel   = $isLoanActa
        ? ($acta->loan?->destination_type === 'branch' ? 'Sucursal' : 'Colaborador')
        : \App\Models\Assignment::destinationLabel(
            $acta->assignment?->destination_type ?? ($isConsolidated ? 'collaborator' : 'collaborator')
          );
    $totalAssets = $actaAssets->count();
@endphp

<div class="row">
    {{-- ── Columna principal ─────────────────────────────────── --}}
    <div class="col-lg-8">

        {{-- Cabecera del acta --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header py-2 d-flex align-items-center justify-content-between"
                 style="border-left:4px solid #0f766e;">
                <h6 class="mb-0 font-weight-bold">
                    <i class="fas fa-file-signature mr-1" style="color:#0f766e;"></i>
                    {{ $acta->acta_number }}
                    <span class="badge badge-{{ $acta->status_color }} ml-1" style="font-size:.72rem;">
                        {{ $acta->status_label }}
                    </span>
                    @if($isConsolidated)
                        <span class="badge badge-info ml-1" style="font-size:.68rem;">
                            <i class="fas fa-layer-group mr-1"></i>Consolidada
                        </span>
                    @endif
                </h6>
                <div class="d-flex align-items-center" style="gap:.4rem;">
                    @if($recipient && !$isLoanActa)
                        <a href="{{ route('tech.expediente.show', $recipient) }}"
                           class="btn btn-sm btn-outline-primary" title="Ver expediente TI">
                            <i class="fas fa-folder-open mr-1"></i> Expediente
                        </a>
                    @elseif($isLoanActa && $acta->loan_id)
                        @php $loanRoute = $acta->loan?->asset?->type?->category === 'TI' ? 'tech.loans.show' : 'assets.loans.show'; @endphp
                        <a href="{{ route($loanRoute, $acta->loan_id) }}"
                           class="btn btn-sm btn-outline-primary" title="Ver préstamo">
                            <i class="fas fa-handshake mr-1"></i> Préstamo
                        </a>
                    @endif
                    @if($acta->status !== \App\Models\Acta::STATUS_COMPLETADA && $acta->status !== \App\Models\Acta::STATUS_ANULADA)
                        <form method="POST" action="{{ route('actas.void', $acta) }}"
                              onsubmit="return confirm('¿Anular este acta?')">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-danger" title="Anular acta">
                                <i class="fas fa-ban mr-1"></i> Anular
                            </button>
                        </form>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Tipo de acta</small>
                        <strong>{{ ucfirst($acta->acta_type) }} / {{ $acta->asset_category_label }}</strong>
                    </div>
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Destino</small>
                        <strong>{{ $destLabel }}</strong>
                    </div>
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Receptor</small>
                        <strong>{{ $recipientName }}</strong>
                    </div>
                    <div class="col-sm-4 mt-2">
                        <small class="text-muted d-block">Colaborador</small>
                        <strong>{{ $recipient?->full_name ?? '—' }}</strong>
                    </div>
                    <div class="col-sm-4 mt-2">
                        <small class="text-muted d-block">Activos incluidos</small>
                        <strong>{{ $totalAssets }} activo{{ $totalAssets !== 1 ? 's' : '' }}</strong>
                    </div>
                    <div class="col-sm-4 mt-2">
                        <small class="text-muted d-block">Fecha generación</small>
                        <strong>{{ $acta->created_at->format('d/m/Y H:i') }}</strong>
                    </div>
                </div>
                @if($isConsolidated && $acta->assignments->isNotEmpty())
                    <div class="mt-2 p-2 rounded" style="background:#eff6ff;border-left:3px solid #3b82f6;">
                        <small class="text-muted">
                            <i class="fas fa-info-circle mr-1 text-primary"></i>
                            Agrupa <strong>{{ $acta->assignments->count() }}</strong> asignación{{ $acta->assignments->count() !== 1 ? 'es' : '' }}:
                            {{ $acta->assignments->pluck('id')->map(fn($id) => '#'.$id)->implode(', ') }}
                        </small>
                    </div>
                @endif
                @if($acta->notes)
                    <div class="mt-2 p-2 rounded" style="background:#f8fafc;border-left:3px solid #cbd5e1;">
                        <small class="text-muted">Notas:</small> {{ $acta->notes }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Activos en el acta --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header py-2">
                <h6 class="mb-0 font-weight-bold">
                    <i class="fas fa-laptop mr-1 text-secondary"></i>
                    Activos incluidos
                    <span class="badge badge-light ml-1">{{ $actaAssets->count() }}</span>
                </h6>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Código</th>
                            <th>Tipo</th>
                            <th>Marca / Modelo</th>
                            <th>Serial</th>
                            @if($showTechColumns)
                                <th>Etiqueta Inventario</th>
                                <th>Activo Fijo</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($actaAssets as $i => $aa)
                        <tr>
                            <td class="text-muted">{{ $i + 1 }}</td>
                            <td><code>{{ $aa->asset->internal_code ?? '—' }}</code></td>
                            <td>{{ $aa->asset->type?->name ?? '—' }}</td>
                            <td>{{ trim(($aa->asset->brand ?? '') . ' ' . ($aa->asset->model ?? '')) ?: '—' }}</td>
                            <td class="text-muted small">{{ $aa->asset->serial ?? '—' }}</td>
                            @if($showTechColumns)
                                <td class="text-muted small">{{ $aa->asset->asset_tag ?? '—' }}</td>
                                <td class="text-muted small">{{ $aa->asset->fixed_asset_code ?? '—' }}</td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $showTechColumns ? 7 : 5 }}" class="text-center text-muted py-3">Sin activos registrados</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Estado de datos del acta: barra compacta, sin detallar los valores --}}
        @if($template)
        <div class=”d-flex align-items-center px-1 mb-3” style=”gap:.5rem;font-size:.8rem;”>
            <i class=”fas fa-robot text-success”></i>
            <span class=”text-muted”>
                AXVOS detectó
                <strong class=”text-dark”>{{ $totalAssets }} activo{{ $totalAssets !== 1 ? 's' : '' }}</strong>
                @if($editableFields->isNotEmpty())
                    y <strong class=”text-warning”>{{ $editableFields->count() }} campo{{ $editableFields->count() !== 1 ? 's' : '' }} pendiente{{ $editableFields->count() !== 1 ? 's' : '' }}</strong>.
                @else
                    — plantilla lista.
                @endif
            </span>
            @if($editableFields->isNotEmpty() && !in_array($acta->status, [\App\Models\Acta::STATUS_COMPLETADA, \App\Models\Acta::STATUS_ANULADA]))
                <a href=”#campos-pendientes” class=”ml-auto text-primary” style=”font-size:.75rem;white-space:nowrap;”>
                    <i class=”fas fa-chevron-down mr-1”></i>Completar
                </a>
            @endif
        </div>

        {{-- Formulario de campos manuales (solo si los hay y el acta no está cerrada) --}}
        @if($editableFields->isNotEmpty() && !in_array($acta->status, [\App\Models\Acta::STATUS_COMPLETADA, \App\Models\Acta::STATUS_ANULADA]))
        <div id=”campos-pendientes” class=”card shadow-sm mb-3” style=”border-left:3px solid #f59e0b;”>
            <div class=”card-header py-2”>
                <h6 class=”mb-0 font-weight-bold” style=”font-size:.82rem;”>
                    <i class=”fas fa-pencil-alt mr-1 text-warning”></i> Campos pendientes
                </h6>
            </div>
            <div class=”card-body”>
                <form method=”POST” action=”{{ route('actas.fields.update', $acta) }}”>
                    @csrf
                    <div class=”row”>
                        @foreach($editableFields as $field)
                            <div class=”col-md-{{ $field['input_type'] === 'textarea' ? '12' : '6' }}”>
                                <div class=”form-group mb-2”>
                                    <label class=”text-muted mb-1 d-block” style=”font-size:.75rem;”>{{ $field['label'] }}</label>
                                    @if($field['input_type'] === 'textarea')
                                        <textarea name=”fields[{{ $field['key'] }}]” rows=”2”
                                                  class=”form-control form-control-sm”>{{ old('fields.'.$field['key'], $field['value']) }}</textarea>
                                    @else
                                        <input type=”{{ $field['input_type'] }}”
                                               name=”fields[{{ $field['key'] }}]”
                                               class=”form-control form-control-sm”
                                               value=”{{ old('fields.'.$field['key'], $field['value']) }}”>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button class=”btn btn-sm btn-primary”>
                        <i class=”fas fa-save mr-1”></i> Guardar campos
                    </button>
                </form>
            </div>
        </div>
        @endif
        @endif

    </div>

    {{-- ── Columna lateral: firmas ──────────────────────────── --}}
    <div class="col-lg-4">

        {{-- ── Documentos del Acta ── --}}
        <div class="card shadow-sm mb-3" style="border-top:3px solid #0f766e;">
            <div class="card-header py-2">
                <h6 class="mb-0 font-weight-bold" style="font-size:.85rem;">
                    <i class="fas fa-file-alt mr-1" style="color:#0f766e;"></i> Documentos
                </h6>
            </div>
            <div class="card-body p-0">

                {{-- ── AXVOS (siempre disponible) ── --}}
                <div class="px-3 py-2 border-bottom">
                    <p class="mb-2 text-muted" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;font-weight:600;">
                        <i class="fas fa-robot mr-1"></i> Formato AXVOS
                    @if($template)
                        <p class="mb-3" style="font-size:.78rem;">
                            <i class="fas fa-check-circle text-success mr-1"></i>
                            <strong>{{ $template->name }}</strong>
                        </p>

                        {{-- Paso 1 --}}
                        <div class="d-flex align-items-center mb-1" style="gap:.5rem;">
                            <span class="badge badge-secondary" style="font-size:.65rem;min-width:18px;">1</span>
                            <span style="font-size:.75rem;color:#6c757d;">Editar en Excel</span>
                        </div>
                        {{-- Botón Excel: siempre activo si hay plantilla y no está anulada --}}
                        @if($acta->xlsx_draft_path && $acta->status !== \App\Models\Acta::STATUS_ANULADA)
                            <div class="d-flex mb-3" style="gap:.4rem;">
                                <a href="{{ route('actas.excel.onlyoffice', $acta) }}"
                                   class="btn btn-sm btn-primary flex-fill">
                                    <i class="fas fa-file-excel mr-1"></i> Abrir en Excel
                                </a>
                                <form method="POST" action="{{ route('actas.excel.draft.generate', $acta) }}" style="margin:0;">
                                    @csrf
                                    <input type="hidden" name="open_editor" value="1">
                                    <button class="btn btn-sm btn-outline-primary" title="Regenerar Excel desde plantilla">
                                        <i class="fas fa-redo"></i>
                                    </button>
                                </form>
                            </div>
                        @elseif($acta->status !== \App\Models\Acta::STATUS_ANULADA)
                            <form method="POST" action="{{ route('actas.excel.draft.generate', $acta) }}" class="mb-3">
                                @csrf
                                <input type="hidden" name="open_editor" value="1">
                                <button class="btn btn-sm btn-primary btn-block">
                                    <i class="fas fa-file-excel mr-1"></i> Generar y abrir en Excel
                                </button>
                            </form>
                        @endif

                        {{-- Paso 2: PDF — disponible si hay xlsx O se puede generar directo --}}
                        <div class="d-flex align-items-center mb-1" style="gap:.5rem;">
                            <span class="badge badge-secondary" style="font-size:.65rem;min-width:18px;">2</span>
                            <span style="font-size:.75rem;color:#6c757d;">Generar PDF con plantilla</span>
                        </div>
                        @if($acta->status !== \App\Models\Acta::STATUS_ANULADA)
                        <form method="POST" action="{{ route('actas.pdf.desde-plantilla', $acta) }}" class="mb-2">
                            @csrf
                            <button class="btn btn-sm btn-success btn-block"
                                    {{ !$acta->xlsx_draft_path ? 'disabled' : '' }}
                                    title="{{ !$acta->xlsx_draft_path ? 'Primero genera el Excel (paso 1)' : 'Generar PDF desde el Excel guardado' }}">
                                <i class="fas fa-file-pdf mr-1"></i> Generar PDF
                            </button>
                        </form>
                        @endif

                        @if($acta->pdf_path)
                            <div class="d-flex mt-2" style="gap:.4rem;">
                                <a href="{{ route('actas.pdf.plantilla.preview', $acta) }}" target="_blank"
                                   class="btn btn-sm btn-outline-secondary flex-fill">
                                    <i class="fas fa-eye mr-1"></i> Ver PDF
                                </a>
                                <a href="{{ route('actas.pdf.plantilla.download', $acta) }}"
                                   class="btn btn-sm btn-outline-success flex-fill">
                                    <i class="fas fa-download mr-1"></i> Descargar
                                </a>
                            </div>
                        @endif

                    @else
                        <p class="text-muted mb-0" style="font-size:.78rem;">
                            <i class="fas fa-exclamation-triangle text-warning mr-1"></i>
                            Sin plantilla configurada.
                            <a href="{{ route('admin.acta-templates.index') }}" class="text-primary d-block mt-1">
                                Subir plantilla →
                            </a>
                        </p>
                    @endif
                </div>

            </div>
        </div>

        {{-- Acciones --}}
        @if(in_array($acta->status, [\App\Models\Acta::STATUS_BORRADOR, \App\Models\Acta::STATUS_ENVIADA, \App\Models\Acta::STATUS_FIRMADA_COLABORADOR, \App\Models\Acta::STATUS_FIRMADA_RESPONSABLE]))
        <div class="card shadow-sm mb-3" style="border-top:3px solid #1e3a8a;">
            <div class="card-body">
                <p class="font-weight-bold mb-2" style="font-size:.85rem;">
                    <i class="fas fa-paper-plane mr-1" style="color:#1e3a8a;"></i>
                    {{ $acta->status === \App\Models\Acta::STATUS_ENVIADA ? 'Re-enviar para firma' : 'Enviar para firma' }}
                </p>
                <form method="POST" action="{{ route('actas.send', $acta) }}">
                    @csrf

                    {{-- Campo de email por cada firmante pendiente --}}
                    @foreach($acta->signatures as $sig)
                        @if(!$sig->isSigned())
                        <div class="mb-2">
                            <label class="text-muted mb-1 d-block" style="font-size:.75rem;">
                                <i class="fas fa-user mr-1"></i>
                                {{ $sig->role_label }}
                                @if($sig->signer_name)
                                    — <strong>{{ $sig->signer_name }}</strong>
                                @endif
                            </label>
                            <input type="email"
                                   name="emails[{{ $sig->id }}]"
                                   class="form-control form-control-sm"
                                   value="{{ old('emails.'.$sig->id, $sig->signer_email) }}"
                                   placeholder="correo@ejemplo.com"
                                   required>
                        </div>
                        @endif
                    @endforeach

                    <div class="mb-2">
                        <label class="text-muted mb-1 d-block" style="font-size:.75rem;">
                            <i class="fas fa-user-plus mr-1"></i>
                            Tercer correo (opcional)
                        </label>
                        <input type="email"
                               name="third_email"
                               class="form-control form-control-sm"
                               value="{{ old('third_email') }}"
                               placeholder="tercero@ejemplo.com">
                    </div>

                    <button class="btn btn-primary btn-sm btn-block mt-2">
                        <i class="fas fa-paper-plane mr-1"></i>
                        {{ $acta->status === \App\Models\Acta::STATUS_ENVIADA ? 'Re-enviar acta (PDF adjunto)' : 'Enviar acta (PDF adjunto)' }}
                    </button>
                </form>
            </div>
        </div>
        @endif

        {{-- Firma interna del gestor --}}
        @if($mySignature && !$mySignature->isSigned())
        <div class="card shadow-sm mb-3" style="border-top:3px solid #0f766e;">
            <div class="card-header py-2">
                <h6 class="mb-0 font-weight-bold" style="font-size:.85rem;">
                    <i class="fas fa-pen-nib mr-1" style="color:#0f766e;"></i>
                    Su firma ({{ $mySignature->role_label }})
                </h6>
            </div>
            <div class="card-body">
                <div id="internalSignPad" class="mb-2" style="border:1px solid #dee2e6;border-radius:6px;background:#fafafa;">
                    <canvas id="internalCanvas" width="340" height="120" style="width:100%;touch-action:none;"></canvas>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <button type="button" id="clearInternalSign" class="btn btn-xs btn-outline-secondary">
                        <i class="fas fa-eraser mr-1"></i> Limpiar
                    </button>
                    <span class="text-muted small">Firme con el mouse o con el dedo</span>
                </div>
                <form method="POST" action="{{ route('actas.sign.internal', $acta) }}" id="internalSignForm">
                    @csrf
                    <input type="hidden" name="signature_type" value="drawn">
                    <input type="hidden" name="signature_data" id="internalSignData">
                    <button type="submit" class="btn btn-sm btn-success btn-block">
                        <i class="fas fa-signature mr-1"></i> Guardar mi firma
                    </button>
                </form>
            </div>
        </div>
        @endif

        {{-- Estado de firmas --}}
        <div class="card shadow-sm">
            <div class="card-header py-2">
                <h6 class="mb-0 font-weight-bold" style="font-size:.85rem;">
                    <i class="fas fa-users mr-1 text-secondary"></i>
                    Estado de firmas
                </h6>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @foreach($acta->signatures as $sig)
                    <li class="list-group-item px-3 py-2">
                        <div class="d-flex align-items-start justify-content-between">
                            <div>
                                <span class="d-block font-weight-bold" style="font-size:.85rem;">
                                    {{ $sig->signer_name }}
                                </span>
                                <span class="text-muted small">{{ $sig->role_label }}</span>
                                @if($sig->signer_email)
                                    <span class="d-block text-muted" style="font-size:.75rem;">{{ $sig->signer_email }}</span>
                                @endif
                            </div>
                            <div class="text-right ml-2">
                                @if($sig->isSigned())
                                    <span class="badge badge-success badge-pill">Firmado</span>
                                    <small class="d-block text-muted" style="font-size:.7rem;">{{ $sig->signed_at->format('d/m/Y H:i') }}</small>
                                    {{-- Mostrar firma --}}
                                    @if($sig->signature_data)
                                        <img src="{{ $sig->signature_data }}"
                                             style="max-width:80px;max-height:40px;border:1px solid #dee2e6;border-radius:4px;margin-top:4px;"
                                             alt="Firma">
                                    @endif
                                @else
                                    <span class="badge badge-secondary badge-pill">Pendiente</span>
                                    @if($sig->token && $sig->isTokenValid())
                                        <a href="{{ url('/sign/' . $sig->token) }}"
                                           class="d-block text-muted mt-1" style="font-size:.72rem;" target="_blank">
                                            <i class="fas fa-link mr-1"></i> Enlace de firma
                                        </a>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Modal: Sin plantilla configurada --}}
        <div class="modal fade" id="noTemplateModal" tabindex="-1" role="dialog" aria-labelledby="noTemplateModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header" style="background:#f8f9fa;border-bottom:1px solid #dee2e6;">
                        <h5 class="modal-title" id="noTemplateModalLabel" style="font-size:.95rem;font-weight:600;">
                            <i class="fas fa-info-circle text-info mr-2"></i>
                            Sin plantilla personalizada
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body py-4">
                        <p class="text-muted mb-0" style="font-size:.9rem;line-height:1.6;">
                            No se ha adjuntado una plantilla personalizada.<br>
                            Se generará el documento usando el <strong>formato predeterminado de AXVOS</strong>.<br><br>
                            Si deseas, puedes adjuntar una plantilla personalizada de empresa.
                        </p>
                    </div>
                    <div class="modal-footer" style="border-top:1px solid #dee2e6;gap:.5rem;">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">
                            Cancelar
                        </button>
                        <a href="{{ route('admin.acta-templates.create') }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-upload mr-1"></i> Adjuntar plantilla
                        </a>
                        <button type="button" id="generateAxvosBtn" class="btn btn-sm btn-success">
                            <i class="fas fa-file-pdf mr-1"></i> Generar con AXVOS
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
<script>
(function() {
    const canvas = document.getElementById('internalCanvas');
    if (!canvas) return;

    const pad = new SignaturePad(canvas, { penColor: '#1e293b' });

    // Ajustar resolución en HiDPI
    function resizeCanvas() {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width  = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext('2d').scale(ratio, ratio);
        pad.clear();
    }
    window.addEventListener('resize', resizeCanvas);
    resizeCanvas();

    document.getElementById('clearInternalSign').addEventListener('click', () => pad.clear());

    document.getElementById('internalSignForm').addEventListener('submit', function (e) {
        if (pad.isEmpty()) {
            e.preventDefault();
            alert('Por favor dibuje su firma antes de guardar.');
            return;
        }
        document.getElementById('internalSignData').value = pad.toDataURL('image/png');
    });
})();

// Oculta enlace legado con comillas tipográficas que genera URL inválida.
(function () {
    document.querySelectorAll('a').forEach((a) => {
        if (a.textContent.trim() === 'Sube una plantilla') {
            a.style.display = 'none';
        }
    });
})();

// Modal: Sin plantilla - manejar acción de generar AXVOS
(function () {
    let axvosAction = 'download'; // default
    const modal = document.getElementById('noTemplateModal');
    const generateBtn = document.getElementById('generateAxvosBtn');

    if (!modal || !generateBtn) return;

    // Detectar qué botón abrió el modal
    modal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        if (button) {
            axvosAction = button.getAttribute('data-action') || 'download';
        }
    });

    // Generar con AXVOS según la acción seleccionada
    generateBtn.addEventListener('click', function () {
        const actaId = {{ $acta->id }};
        let url;

        if (axvosAction === 'preview') {
            url = '{{ route("actas.preview", $acta) }}';
            window.open(url, '_blank');
        } else {
            url = '{{ route("actas.pdf", $acta) }}';
            window.location.href = url;
        }

        // Cerrar modal
        $('#noTemplateModal').modal('hide');
    });
})();
</script>
@stop
