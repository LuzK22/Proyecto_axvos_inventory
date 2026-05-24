@extends('adminlte::page')

@section('title', 'Expediente - ' . $collaborator->full_name)

@section('css')
<style>
    :root {
        --corp-primary: #0f4c81;
        --corp-primary-soft: #f0f7ff;
        --corp-accent: #0ea5a4;
        --corp-border: #e2e8f0;
        --corp-muted: #64748b;
        --corp-bg: #f8fafc;
        
        --ti-theme: #2563eb;
        --ti-theme-soft: #eff6ff;
        --otro-theme: #0d9488;
        --otro-theme-soft: #f0fdfa;
        --loan-theme: #d97706;
        --loan-theme-soft: #fffbeb;
        --lic-theme: #7c3aed;
        --lic-theme-soft: #f5f3ff;
        --hist-theme: #475569;
        --hist-theme-soft: #f8fafc;
    }
    
    .exp-shell {
        background: #ffffff;
        border: 1px solid var(--corp-border);
        border-radius: 0.75rem;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
    }
    
    .exp-hero {
        background: linear-gradient(to right, #f8fafc, #ffffff);
        border-bottom: 1px solid var(--corp-border);
        padding: 1.5rem;
    }
    
    .avatar-circle {
        width: 64px;
        height: 64px;
        background: linear-gradient(135deg, var(--corp-primary) 0%, #1d4ed8 100%);
        color: #ffffff;
        font-size: 1.5rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        box-shadow: 0 4px 10px rgba(15, 76, 81, 0.15);
        border: 3px solid #ffffff;
    }
    
    .meta-item {
        font-size: 0.85rem;
        color: var(--corp-muted);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .meta-item i {
        color: var(--corp-primary);
        font-size: 0.9rem;
        width: 16px;
    }
    
    .exp-tabs {
        border-bottom: 1px solid var(--corp-border);
        background: #f8fafc;
        padding: 0 1rem;
    }
    
    .exp-tabs .nav {
        gap: 0.25rem;
        padding-top: 0.5rem;
    }
    
    .exp-tabs .nav-link {
        border: 0;
        color: var(--corp-muted);
        font-weight: 600;
        font-size: 0.85rem;
        padding: 0.75rem 1rem;
        border-radius: 0.5rem 0.5rem 0 0;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .exp-tabs .nav-link:hover {
        background: #e2e8f0;
        color: #0f172a;
        text-decoration: none;
    }
    
    .exp-tabs .nav-link.tab-ti.active { color: var(--ti-theme); background: #ffffff; border-top: 3px solid var(--ti-theme); box-shadow: 0 -4px 6px -1px rgba(0,0,0,0.02); }
    .exp-tabs .nav-link.tab-otro.active { color: var(--otro-theme); background: #ffffff; border-top: 3px solid var(--otro-theme); box-shadow: 0 -4px 6px -1px rgba(0,0,0,0.02); }
    .exp-tabs .nav-link.tab-loans-ti.active { color: var(--loan-theme); background: #ffffff; border-top: 3px solid var(--loan-theme); box-shadow: 0 -4px 6px -1px rgba(0,0,0,0.02); }
    .exp-tabs .nav-link.tab-loans-otro.active { color: #8b5cf6; background: #ffffff; border-top: 3px solid #8b5cf6; box-shadow: 0 -4px 6px -1px rgba(0,0,0,0.02); }
    .exp-tabs .nav-link.tab-lic.active { color: var(--lic-theme); background: #ffffff; border-top: 3px solid var(--lic-theme); box-shadow: 0 -4px 6px -1px rgba(0,0,0,0.02); }
    .exp-tabs .nav-link.tab-hist.active { color: var(--hist-theme); background: #ffffff; border-top: 3px solid var(--hist-theme); box-shadow: 0 -4px 6px -1px rgba(0,0,0,0.02); }

    .pane-ti { border-top: 1px solid var(--corp-border); }
    .pane-otro { border-top: 1px solid var(--corp-border); }
    .pane-loans-ti { border-top: 1px solid var(--corp-border); }
    .pane-loans-otro { border-top: 1px solid var(--corp-border); }
    .pane-lic { border-top: 1px solid var(--corp-border); }
    .pane-hist { border-top: 1px solid var(--corp-border); }

    .toolbar {
        background: #ffffff;
        border-bottom: 1px solid var(--corp-border);
        padding: 0.75rem 1.25rem;
    }
    
    .toolbar label {
        font-size: 0.78rem;
        color: #334155;
        margin-bottom: 0;
        cursor: pointer;
    }
    
    .tbl-wrap {
        background: #ffffff;
    }
    
    .tbl-head th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .05em;
        border-bottom: 2px solid var(--corp-border);
        padding: 0.75rem 1rem;
    }
    
    .table td {
        padding: 0.75rem 1rem;
        vertical-align: middle;
        font-size: 0.85rem;
        color: #334155;
    }
    
    .badge-soft {
        background: var(--corp-primary-soft);
        color: var(--corp-primary);
        border: 1px solid #d0e7ff;
        padding: 0.25rem 0.5rem;
        font-weight: 600;
        font-size: 0.75rem;
        border-radius: 0.375rem;
    }
    
    .badge-soft-success {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
        padding: 0.25rem 0.5rem;
        font-weight: 600;
        font-size: 0.75rem;
        border-radius: 0.375rem;
    }
    
    .badge-soft-warning {
        background: #fffbeb;
        color: #92400e;
        border: 1px solid #fde68a;
        padding: 0.25rem 0.5rem;
        font-weight: 600;
        font-size: 0.75rem;
        border-radius: 0.375rem;
    }
    
    .badge-soft-danger {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
        padding: 0.25rem 0.5rem;
        font-weight: 600;
        font-size: 0.75rem;
        border-radius: 0.375rem;
    }
    
    .badge-soft-secondary {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
        padding: 0.25rem 0.5rem;
        font-weight: 600;
        font-size: 0.75rem;
        border-radius: 0.375rem;
    }
    
    .detail-btn {
        border-radius: 0.375rem;
        transition: all 0.2s ease;
    }
    
    .detail-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }
    
    .stats-card {
        background: #ffffff;
        border: 1px solid var(--corp-border);
        border-radius: 0.5rem;
        padding: 0.85rem 1rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        transition: all 0.2s ease;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    }
    
    .stats-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        border-color: #cbd5e1;
    }
    
    .stats-icon {
        width: 40px;
        height: 40px;
        border-radius: 0.375rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
    }
    
    .stats-ti { background: var(--ti-theme-soft); color: var(--ti-theme); }
    .stats-otro { background: var(--otro-theme-soft); color: var(--otro-theme); }
    .stats-loans { background: var(--loan-theme-soft); color: var(--loan-theme); }
    .stats-lic { background: var(--lic-theme-soft); color: var(--lic-theme); }
    
    .gap-2 { gap: 0.5rem; }
    .gap-3 { gap: 0.75rem; }
</style>
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb bg-transparent mb-0 p-0" style="font-size: 0.85rem;">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('collaborators.index') }}">Colaboradores</a></li>
            <li class="breadcrumb-item active">{{ $collaborator->full_name }}</li>
        </ol>
    </nav>
    <div>
        @can('collaborators.edit')
            <a href="{{ route('collaborators.edit', $collaborator) }}" class="btn btn-sm btn-warning mr-1">
                <i class="fas fa-edit mr-1"></i> Editar Perfil
            </a>
        @endcan
        <a href="{{ route('collaborators.index') }}" class="btn btn-sm btn-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Volver al listado
        </a>
    </div>
</div>
@stop

@section('content')
@include('partials._alerts')

@php
    $u = auth()->user();
    $isAdminOrGeneral = $u->hasAnyRole(['Admin', 'Gestor_General']);
    $isTi = $u->hasRole('Auxiliar_TI');
    $isOtros = $u->hasAnyRole(['Gestor_Activos', 'Auxiliar_Activos']);

    if ($isAdminOrGeneral) { $canTI = true; $canOTRO = true; }
    elseif ($isTi) { $canTI = true; $canOTRO = false; }
    elseif ($isOtros) { $canTI = false; $canOTRO = true; }
    else { $canTI = $u->can('tech.assets.view'); $canOTRO = $u->can('assets.view'); }

    $defaultTab = $canTI ? 'ti' : ($canOTRO ? 'otro' : 'hist');
    $historyTI = $assignmentHistory->where('asset_category', 'TI');
    $historyOTRO = $assignmentHistory->where('asset_category', 'OTRO');
    $visibleHistory = ($canTI && $canOTRO) ? $assignmentHistory : ($canTI ? $historyTI : $historyOTRO);

    $modalidad = match($collaborator->modalidad_trabajo ?? 'presencial') {
        'remoto' => 'Remoto',
        'hibrido' => 'Híbrido',
        default => 'Presencial',
    };

    // Calcular iniciales para el avatar
    $words = explode(' ', trim($collaborator->full_name));
    $initials = '';
    if (count($words) >= 2) {
        $initials = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    } else {
        $initials = strtoupper(substr($words[0] ?? 'C', 0, 2));
    }
@endphp

<div class="exp-shell mb-4">
    {{-- ENCABEZADO EJECUTIVO --}}
    <div class="exp-hero">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="avatar-circle">
                    {{ $initials }}
                </div>
                <div>
                    <h3 class="mb-1 font-weight-bold text-dark" style="font-size: 1.35rem; letter-spacing: -0.01em;">{{ $collaborator->full_name }}</h3>
                    <div class="d-flex flex-wrap align-items-center gap-3 mt-1">
                        <span class="meta-item"><i class="fas fa-briefcase"></i>{{ $collaborator->position ?? 'Sin cargo' }}</span>
                        <span class="meta-item"><i class="fas fa-sitemap"></i>{{ $collaborator->area ?? 'Sin área' }}</span>
                        <span class="meta-item"><i class="fas fa-map-marker-alt"></i>{{ $collaborator->branch?->name ?? 'Sin sede' }}</span>
                    </div>
                </div>
            </div>
            <div class="text-md-right d-flex flex-wrap align-items-center gap-2 mt-2 mt-md-0">
                <span class="badge px-2 py-1.5 font-weight-bold {{ $collaborator->active ? 'badge-soft-success' : 'badge-soft-secondary' }}" style="font-size: 0.75rem;">
                    <i class="fas {{ $collaborator->active ? 'fa-check-circle' : 'fa-times-circle' }} mr-1"></i>{{ $collaborator->active ? 'Activo' : 'Inactivo' }}
                </span>
                <span class="badge badge-soft px-2 py-1.5 font-weight-bold" style="font-size: 0.75rem;">
                    <i class="fas fa-laptop-house mr-1"></i>{{ $modalidad }}
                </span>
            </div>
        </div>
        
        <hr class="my-3" style="border-top: 1px solid var(--corp-border);">
        
        {{-- MICRO DETALLES DE CONTACTO --}}
        <div class="row text-muted small">
            <div class="col-sm-4 mb-2 mb-sm-0">
                <strong><i class="far fa-id-card text-muted mr-1"></i> Documento:</strong> {{ $collaborator->document }}
            </div>
            <div class="col-sm-4 mb-2 mb-sm-0">
                <strong><i class="far fa-envelope text-muted mr-1"></i> Correo:</strong> {{ $collaborator->email ?? '—' }}
            </div>
            <div class="col-sm-4">
                <strong><i class="fas fa-phone-alt text-muted mr-1"></i> Teléfono:</strong> {{ $collaborator->phone ?? '—' }}
            </div>
        </div>
    </div>

    {{-- RESUMEN INDIVIDUAL EN TIEMPO REAL --}}
    <div class="bg-light p-3 border-bottom" style="border-bottom-color: var(--corp-border) !important;">
        <div class="row">
            @if($canTI)
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <div class="stats-card">
                    <div class="stats-icon stats-ti">
                        <i class="fas fa-laptop"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Equipos TI</div>
                        <div class="h5 font-weight-bold mb-0 text-dark">{{ $stats['ti'] }}</div>
                    </div>
                </div>
            </div>
            @endif
            @if($canOTRO)
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <div class="stats-card">
                    <div class="stats-icon stats-otro">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Otros Activos</div>
                        <div class="h5 font-weight-bold mb-0 text-dark">{{ $stats['otro'] }}</div>
                    </div>
                </div>
            </div>
            @endif
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <div class="stats-card">
                    <div class="stats-icon stats-loans">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Préstamos Activos</div>
                        <div class="h5 font-weight-bold mb-0 text-dark">{{ $stats['loans_ti'] + $stats['loans_otro'] }}</div>
                    </div>
                </div>
            </div>
            @if($canTI)
            <div class="col-md-3 col-sm-6">
                <div class="stats-card">
                    <div class="stats-icon stats-lic">
                        <i class="fas fa-key"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Licencias Software</div>
                        <div class="h5 font-weight-bold mb-0 text-dark">{{ $stats['licenses'] }}</div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- MENU DE PESTAÑAS REDISEÑADO --}}
    <div class="exp-tabs">
        <ul class="nav" id="expTabs" role="tablist">
            @if($canTI)
                <li class="nav-item">
                    <a class="nav-link tab-ti {{ $defaultTab==='ti'?'active':'' }}" data-toggle="tab" href="#pane-ti">
                        <i class="fas fa-laptop"></i>Activos TI
                    </a>
                </li>
            @endif
            @if($canOTRO)
                <li class="nav-item">
                    <a class="nav-link tab-otro {{ $defaultTab==='otro'?'active':'' }}" data-toggle="tab" href="#pane-otro">
                        <i class="fas fa-boxes"></i>Otros Activos
                    </a>
                </li>
            @endif
            @if($canTI)
                <li class="nav-item">
                    <a class="nav-link tab-loans-ti" data-toggle="tab" href="#pane-loans-ti">
                        <i class="fas fa-clock"></i>Préstamos TI
                    </a>
                </li>
            @endif
            @if($canOTRO)
                <li class="nav-item">
                    <a class="nav-link tab-loans-otro" data-toggle="tab" href="#pane-loans-otro">
                        <i class="fas fa-clock"></i>Préstamos Otros
                    </a>
                </li>
            @endif
            @if($canTI)
                <li class="nav-item">
                    <a class="nav-link tab-lic" data-toggle="tab" href="#pane-lic">
                        <i class="fas fa-key"></i>Licencias Software
                    </a>
                </li>
            @endif
            <li class="nav-item">
                <a class="nav-link tab-hist {{ $defaultTab==='hist'?'active':'' }}" data-toggle="tab" href="#pane-hist">
                    <i class="fas fa-history"></i>Historial completo
                </a>
            </li>
        </ul>
    </div>

    {{-- CONTENEDORES DE INFORMACION --}}
    <div class="tab-content">
        
        {{-- PESTAÑA: ACTIVOS TI --}}
        @if($canTI)
        <div class="tab-pane fade pane-ti {{ $defaultTab==='ti'?'show active':'' }}" id="pane-ti">
            <div class="toolbar d-flex justify-content-between align-items-center" data-col-control="ti">
                <span class="text-muted font-weight-bold small"><i class="fas fa-filter mr-1 text-primary"></i> Columnas del inventario TI</span>
                <div>
                    <button type="button" class="btn btn-xs btn-outline-primary" data-toggle-col-filter="ti">
                        <i class="fas fa-cog mr-1"></i> Personalizar columnas
                    </button>
                </div>
            </div>
            
            {{-- Panel de Selección de Columnas TI --}}
            <div class="bg-light p-2 border-bottom d-none" data-col-filter-panel="ti">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button class="btn btn-xs btn-outline-secondary" data-col-preset="ti" data-preset="basic">Básica</button>
                    <button class="btn btn-xs btn-outline-secondary" data-col-preset="ti" data-preset="all">Completa</button>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="code" checked> Código</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="tag" checked> Tag</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="fixed"> Código Fijo</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="branch"> Sede</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="type" checked> Tipo</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="brand" checked> Marca</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="model" checked> Modelo</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="serial" checked> Serial</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="status" checked> Estado</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="detail" checked> Ver</label>
                </div>
            </div>

            <div class="tbl-wrap table-responsive" data-col-table="ti">
                <table class="table table-hover mb-0">
                    <thead class="tbl-head">
                        <tr>
                            <th class="pl-4 col-code">Código</th>
                            <th class="col-tag">Tag</th>
                            <th class="col-fixed">Cód Fijo</th>
                            <th class="col-branch">Sede</th>
                            <th class="col-type">Tipo</th>
                            <th class="col-brand">Marca</th>
                            <th class="col-model">Modelo</th>
                            <th class="col-serial">Serial</th>
                            <th class="col-status">Estado</th>
                            <th class="col-detail text-center">Ficha</th>
                            <th class="text-right pr-4">Gestión</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($tiItems as $it)
                        @php $a = $it->asset; @endphp
                        <tr>
                            <td class="pl-4 col-code font-weight-bold"><span class="badge-soft">{{ $a->internal_code ?? '-' }}</span></td>
                            <td class="col-tag"><code>{{ $a->asset_tag ?? '-' }}</code></td>
                            <td class="col-fixed">{{ $a->fixed_asset_code ?? '-' }}</td>
                            <td class="col-branch">{{ $a->branch?->name ?? '-' }}</td>
                            <td class="col-type">{{ $a->type?->name ?? '-' }}</td>
                            <td class="col-brand font-weight-bold">{{ $a->brand ?? '-' }}</td>
                            <td class="col-model">{{ $a->model ?? '-' }}</td>
                            <td class="col-serial"><code>{{ $a->serial ?? '-' }}</code></td>
                            <td class="col-status">
                                <span class="badge {{ $a->status?->name === 'Disponible' ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                                    {{ $a->status?->name ?? '—' }}
                                </span>
                            </td>
                            <td class="col-detail text-center">
                                <a href="{{ url('/tech/assets/'.$a->id) }}" class="btn btn-xs btn-outline-primary detail-btn" title="Ver ficha técnica">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                            <td class="text-right pr-4">
                                @can('tech.assets.assign')
                                    @if($it->assignment_id)
                                        <a href="{{ route('tech.assignments.return', ['assignment' => $it->assignment_id, 'asset_ids' => $a->id]) }}" class="btn btn-xs btn-outline-warning mr-1" title="Retornar / Liberar Activo">
                                            <i class="fas fa-undo"></i>
                                        </a>
                                        <a href="{{ route('tech.assignments.show', $it->assignment_id) }}" class="btn btn-xs btn-outline-info" title="Ver acta de entrega">
                                            <i class="fas fa-clipboard-list"></i>
                                        </a>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted py-5"><i class="fas fa-laptop fa-2x mb-2 text-muted"></i><br>Sin activos de TI asignados actualmente.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- PESTAÑA: OTROS ACTIVOS --}}
        @if($canOTRO)
        <div class="tab-pane fade pane-otro {{ $defaultTab==='otro'?'show active':'' }}" id="pane-otro">
            <div class="toolbar d-flex justify-content-between align-items-center" data-col-control="otro">
                <span class="text-muted font-weight-bold small"><i class="fas fa-filter mr-1 text-teal"></i> Columnas del inventario físico general</span>
                <div>
                    <button type="button" class="btn btn-xs btn-outline-success" data-toggle-col-filter="otro">
                        <i class="fas fa-cog mr-1"></i> Personalizar columnas
                    </button>
                </div>
            </div>
            
            {{-- Panel de Selección de Columnas OTRO --}}
            <div class="bg-light p-2 border-bottom d-none" data-col-filter-panel="otro">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button class="btn btn-xs btn-outline-secondary" data-col-preset="otro" data-preset="basic">Básica</button>
                    <button class="btn btn-xs btn-outline-secondary" data-col-preset="otro" data-preset="all">Completa</button>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="code" checked> Código</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="tag" checked> Tag</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="type" checked> Tipo</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="brand" checked> Marca</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="model" checked> Modelo</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="serial" checked> Serial</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="status" checked> Estado</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="detail" checked> Ver</label>
                </div>
            </div>

            <div class="tbl-wrap table-responsive" data-col-table="otro">
                <table class="table table-hover mb-0">
                    <thead class="tbl-head">
                        <tr>
                            <th class="pl-4 col-code">Código</th>
                            <th class="col-tag">Tag</th>
                            <th class="col-type">Tipo</th>
                            <th class="col-brand">Marca</th>
                            <th class="col-model">Modelo</th>
                            <th class="col-serial">Serial</th>
                            <th class="col-status">Estado</th>
                            <th class="col-detail text-center pr-4">Ficha</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($otroItems as $it)
                        @php $a = $it->asset; @endphp
                        <tr>
                            <td class="pl-4 col-code font-weight-bold"><span class="badge-soft" style="background:#f0fdf4;color:#0f766e;border-color:#bbf7d0;">{{ $a->internal_code ?? '-' }}</span></td>
                            <td class="col-tag"><code>{{ $a->asset_tag ?? '-' }}</code></td>
                            <td class="col-type">{{ $a->type?->name ?? '-' }}</td>
                            <td class="col-brand font-weight-bold">{{ $a->brand ?? '-' }}</td>
                            <td class="col-model">{{ $a->model ?? '-' }}</td>
                            <td class="col-serial"><code>{{ $a->serial ?? '-' }}</code></td>
                            <td class="col-status">
                                <span class="badge badge-soft-success">
                                    {{ $a->status?->name ?? '—' }}
                                </span>
                            </td>
                            <td class="col-detail text-center pr-4">
                                <a href="{{ url('/assets/'.$a->id) }}" class="btn btn-xs btn-outline-success detail-btn" title="Ver ficha técnica">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5"><i class="fas fa-boxes fa-2x mb-2 text-muted"></i><br>Sin otros activos asignados actualmente.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- PESTAÑA: PRESTAMOS TI --}}
        @if($canTI)
        <div class="tab-pane fade pane-loans-ti" id="pane-loans-ti">
            <div class="toolbar d-flex justify-content-between align-items-center" data-col-control="loans-ti">
                <span class="text-muted font-weight-bold small"><i class="fas fa-clock mr-1 text-warning"></i> Préstamos temporales de tecnología</span>
                <button type="button" class="btn btn-xs btn-outline-warning" data-toggle-col-filter="loans-ti">
                    <i class="fas fa-cog mr-1"></i> Personalizar columnas
                </button>
            </div>
            
            <div class="bg-light p-2 border-bottom d-none" data-col-filter-panel="loans-ti">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button class="btn btn-xs btn-outline-secondary" data-col-preset="loans-ti" data-preset="basic">Básica</button>
                    <button class="btn btn-xs btn-outline-secondary" data-col-preset="loans-ti" data-preset="all">Completa</button>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="code" checked> Código</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="type" checked> Tipo</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="brand_model" checked> Marca/Modelo</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="start" checked> Inicio</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="end" checked> Vence</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="days" checked> Días</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="notes" checked> Notas</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="detail" checked> Ver</label>
                </div>
            </div>

            <div class="tbl-wrap table-responsive" data-col-table="loans-ti">
                <table class="table table-hover mb-0">
                    <thead class="tbl-head">
                        <tr>
                            <th class="pl-4 col-code">Código</th>
                            <th class="col-type">Tipo</th>
                            <th class="col-brand_model">Marca / Modelo</th>
                            <th class="col-start">Inicio</th>
                            <th class="col-end">Vence</th>
                            <th class="col-days text-center">Estado de Entrega</th>
                            <th class="col-notes">Notas</th>
                            <th class="col-detail text-center pr-4">Ficha</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($activeTiLoans as $l)
                        @php $a = $l->asset; $days = $l->daysRemaining(); @endphp
                        <tr>
                            <td class="pl-4 col-code font-weight-bold"><span class="badge-soft">{{ $a->internal_code ?? '-' }}</span></td>
                            <td class="col-type">{{ $a->type?->name ?? '-' }}</td>
                            <td class="col-brand_model font-weight-bold">{{ ($a->brand ?? '-') . ' ' . ($a->model ?? '') }}</td>
                            <td class="col-start">{{ $l->start_date->format('d/m/Y') }}</td>
                            <td class="col-end">{{ $l->end_date->format('d/m/Y') }}</td>
                            <td class="col-days text-center">
                                @if($days < 0)
                                    <span class="badge badge-soft-danger"><i class="fas fa-exclamation-circle mr-1"></i>Vencido (hace {{ abs($days) }} días)</span>
                                @elseif($days <= 2)
                                    <span class="badge badge-soft-warning"><i class="fas fa-clock mr-1"></i>Vence en {{ $days }} días</span>
                                @else
                                    <span class="badge badge-soft-success"><i class="fas fa-check-circle mr-1"></i>{{ $days }} días vigentes</span>
                                @endif
                            </td>
                            <td class="col-notes"><span class="text-muted">{{ Str::limit($l->notes, 60) ?? 'Sin notas' }}</span></td>
                            <td class="col-detail text-center pr-4">
                                <a href="{{ url('/tech/assets/'.$a->id) }}" class="btn btn-xs btn-outline-primary detail-btn">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5"><i class="fas fa-handshake fa-2x mb-2 text-muted"></i><br>Sin préstamos de tecnología vigentes.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- PESTAÑA: PRESTAMOS OTROS --}}
        @if($canOTRO)
        <div class="tab-pane fade pane-loans-otro" id="pane-loans-otro">
            <div class="toolbar d-flex justify-content-between align-items-center" data-col-control="loans-otro">
                <span class="text-muted font-weight-bold small"><i class="fas fa-clock mr-1 text-purple" style="color: #7c3aed;"></i> Préstamos temporales físicos generales</span>
                <button type="button" class="btn btn-xs btn-outline-secondary" style="border-color:#7c3aed;color:#7c3aed;" data-toggle-col-filter="loans-otro">
                    <i class="fas fa-cog mr-1"></i> Personalizar columnas
                </button>
            </div>
            
            <div class="bg-light p-2 border-bottom d-none" data-col-filter-panel="loans-otro">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button class="btn btn-xs btn-outline-secondary" data-col-preset="loans-otro" data-preset="basic">Básica</button>
                    <button class="btn btn-xs btn-outline-secondary" data-col-preset="loans-otro" data-preset="all">Completa</button>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="code" checked> Código</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="type" checked> Tipo</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="brand_model" checked> Marca/Modelo</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="start" checked> Inicio</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="end" checked> Vence</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="days" checked> Días</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="notes" checked> Notas</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="detail" checked> Ver</label>
                </div>
            </div>

            <div class="tbl-wrap table-responsive" data-col-table="loans-otro">
                <table class="table table-hover mb-0">
                    <thead class="tbl-head">
                        <tr>
                            <th class="pl-4 col-code">Código</th>
                            <th class="col-type">Tipo</th>
                            <th class="col-brand_model">Marca / Modelo</th>
                            <th class="col-start">Inicio</th>
                            <th class="col-end">Vence</th>
                            <th class="col-days text-center">Estado de Entrega</th>
                            <th class="col-notes">Notas</th>
                            <th class="col-detail text-center pr-4">Ficha</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($activeOtroLoans as $l)
                        @php $a = $l->asset; $days = $l->daysRemaining(); @endphp
                        <tr>
                            <td class="pl-4 col-code font-weight-bold"><span class="badge-soft" style="background:#f5f3ff;color:#7c3aed;border-color:#ddd6fe;">{{ $a->internal_code ?? '-' }}</span></td>
                            <td class="col-type">{{ $a->type?->name ?? '-' }}</td>
                            <td class="col-brand_model font-weight-bold">{{ ($a->brand ?? '-') . ' ' . ($a->model ?? '') }}</td>
                            <td class="col-start">{{ $l->start_date->format('d/m/Y') }}</td>
                            <td class="col-end">{{ $l->end_date->format('d/m/Y') }}</td>
                            <td class="col-days text-center">
                                @if($days < 0)
                                    <span class="badge badge-soft-danger"><i class="fas fa-exclamation-circle mr-1"></i>Vencido (hace {{ abs($days) }} días)</span>
                                @elseif($days <= 2)
                                    <span class="badge badge-soft-warning"><i class="fas fa-clock mr-1"></i>Vence en {{ $days }} días</span>
                                @else
                                    <span class="badge badge-soft-success"><i class="fas fa-check-circle mr-1"></i>{{ $days }} días vigentes</span>
                                @endif
                            </td>
                            <td class="col-notes"><span class="text-muted">{{ Str::limit($l->notes, 60) ?? 'Sin notas' }}</span></td>
                            <td class="col-detail text-center pr-4">
                                <a href="{{ url('/assets/'.$a->id) }}" class="btn btn-xs btn-outline-success detail-btn">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5"><i class="fas fa-handshake fa-2x mb-2 text-muted"></i><br>Sin préstamos de activos físicos vigentes.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- PESTAÑA: LICENCIAS SOFTWARE --}}
        @if($canTI)
        <div class="tab-pane fade pane-lic" id="pane-lic">
            <div class="toolbar">
                <span class="text-muted font-weight-bold small"><i class="fas fa-key mr-1 text-purple" style="color: var(--lic-theme);"></i> Licencias y Asientos de software asignados</span>
            </div>
            
            <div class="tbl-wrap table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="tbl-head">
                        <tr>
                            <th class="pl-4">Software</th>
                            <th>Fabricante</th>
                            <th>Clave de Producto (Key)</th>
                            <th>Fecha Asignación</th>
                            <th class="text-center pr-4">Panel Licencia</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($assignedLicenses as $seat)
                        <tr>
                            <td class="pl-4 font-weight-bold">
                                <span class="badge-soft" style="background:#f5f3ff;color:#7c3aed;border-color:#ddd6fe;">
                                    <i class="fas fa-key text-muted mr-1"></i> {{ $seat->softwareLicense->name }}
                                </span>
                            </td>
                            <td>{{ $seat->softwareLicense->manufacturer ?? 'N/A' }}</td>
                            <td>
                                @if($seat->softwareLicense->license_key)
                                    <code>{{ Str::limit($seat->softwareLicense->license_key, 25) }}</code>
                                @else
                                    <span class="text-muted">Sin clave asignada</span>
                                @endif
                            </td>
                            <td>{{ $seat->assigned_at ? $seat->assigned_at->format('d/m/Y H:i') : 'N/A' }}</td>
                            <td class="text-center pr-4">
                                <a href="{{ route('tech.software-licenses.show', $seat->softwareLicense->id) }}" class="btn btn-xs btn-outline-primary detail-btn" title="Ver detalles y gestionar asientos de la licencia">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5"><i class="fas fa-key fa-2x mb-2 text-muted"></i><br>Sin licencias de software asignadas directamente.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- PESTAÑA: HISTORIAL COMPLETO --}}
        <div class="tab-pane fade pane-hist {{ $defaultTab==='hist'?'show active':'' }}" id="pane-hist">
            <div class="toolbar d-flex justify-content-between align-items-center" data-col-control="hist">
                <span class="text-muted font-weight-bold small"><i class="fas fa-history mr-1 text-secondary"></i> Historial histórico de asignaciones</span>
                <button type="button" class="btn btn-xs btn-outline-dark" data-toggle-col-filter="hist">
                    <i class="fas fa-cog mr-1"></i> Personalizar columnas
                </button>
            </div>
            
            <div class="bg-light p-2 border-bottom d-none" data-col-filter-panel="hist">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button class="btn btn-xs btn-outline-secondary" data-col-preset="hist" data-preset="basic">Básica</button>
                    <button class="btn btn-xs btn-outline-secondary" data-col-preset="hist" data-preset="all">Completa</button>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="id" checked> ID</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="cat" checked> Categoría</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="date" checked> Entrega</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="status" checked> Estado</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="user" checked> Registrado por</label>
                    <label class="ml-2 mb-0"><input type="checkbox" data-col="detail" checked> Ver</label>
                </div>
            </div>

            <div class="tbl-wrap table-responsive" data-col-table="hist">
                <table class="table table-hover mb-0">
                    <thead class="tbl-head">
                        <tr>
                            <th class="pl-4 col-id">ID Acta</th>
                            <th class="col-cat">Categoría</th>
                            <th class="col-date">Fecha Entrega</th>
                            <th class="col-status">Estado</th>
                            <th class="col-user">Registrado por</th>
                            <th class="col-detail text-center pr-4">Acta</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($visibleHistory as $a)
                        <tr>
                            <td class="pl-4 col-id font-weight-bold">#{{ $a->id }}</td>
                            <td class="col-cat">
                                <span class="badge {{ $a->asset_category==='TI'?'badge-primary':'badge-info' }} px-2 py-1 font-weight-bold" style="font-size:0.75rem;">
                                    {{ $a->asset_category }}
                                </span>
                            </td>
                            <td class="col-date font-weight-bold">{{ $a->assignment_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="col-status">
                                <span class="badge {{ $a->status === 'activa' ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                                    {{ ucfirst($a->status) }}
                                </span>
                            </td>
                            <td class="col-user">{{ $a->assignedBy?->name ?? 'Sistema' }}</td>
                            <td class="col-detail text-center pr-4">
                                @if($a->asset_category==='TI')
                                    <a href="{{ route('tech.assignments.show',$a) }}" class="btn btn-xs btn-outline-info detail-btn" title="Ver Acta de Entrega TI">
                                        <i class="fas fa-file-invoice"></i>
                                    </a>
                                @else
                                    <a href="{{ route('assets.assignments.show',$a) }}" class="btn btn-xs btn-outline-info detail-btn" title="Ver Acta de Entrega Físicos">
                                        <i class="fas fa-file-invoice"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5"><i class="fas fa-history fa-2x mb-2 text-muted"></i><br>Sin historial de asignaciones registrado.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@stop

@section('js')
<script>
const tabKey='collab_tab_{{ $collaborator->id }}';
const prevTab=sessionStorage.getItem(tabKey);
if(prevTab){
    const t=document.querySelector(`a[href="${prevTab}"]`);
    if(t) $(t).tab('show');
}
document.querySelectorAll('#expTabs a[data-toggle="tab"]').forEach(a=>a.addEventListener('shown.bs.tab',e=>sessionStorage.setItem(tabKey,e.target.getAttribute('href'))));

function applyCols(scope){
    const c=document.querySelector(`[data-col-control="${scope}"]`);
    const t=document.querySelector(`[data-col-table="${scope}"]`);
    if(!c||!t)return;
    c.querySelectorAll('input[data-col]').forEach(i=>t.querySelectorAll(`.col-${i.dataset.col}`).forEach(el=>el.style.display=i.checked?'':'none'));
}
function saveCols(scope){
    const c=document.querySelector(`[data-col-control="${scope}"]`); if(!c)return;
    const state={}; c.querySelectorAll('input[data-col]').forEach(i=>state[i.dataset.col]=i.checked);
    localStorage.setItem(`collab_cols_${scope}`, JSON.stringify(state));
}
function loadCols(scope){
    const c=document.querySelector(`[data-col-control="${scope}"]`); if(!c)return;
    const raw=localStorage.getItem(`collab_cols_${scope}`); if(!raw)return;
    try{const state=JSON.parse(raw); c.querySelectorAll('input[data-col]').forEach(i=>{if(state[i.dataset.col]!==undefined)i.checked=!!state[i.dataset.col];});}catch(e){}
}
function preset(scope,name){
    const c=document.querySelector(`[data-col-control="${scope}"]`); if(!c)return;
    const basicMap={
        'ti':['code','tag','type','brand','model','serial','status','detail'],
        'otro':['code','tag','type','brand','model','serial','status','detail'],
        'loans-ti':['code','type','brand_model','start','end','days','notes','detail'],
        'loans-otro':['code','type','brand_model','start','end','days','notes','detail'],
        'hist':['id','cat','date','status','user','detail']
    };
    const basic=basicMap[scope] || [];
    c.querySelectorAll('input[data-col]').forEach(i=>i.checked=(name==='all')?true:basic.includes(i.dataset.col));
    saveCols(scope); applyCols(scope);
}
['ti','otro','loans-ti','loans-otro','hist'].forEach(scope=>{
    const c=document.querySelector(`[data-col-control="${scope}"]`); if(!c)return;
    loadCols(scope); applyCols(scope);
    c.querySelectorAll('input[data-col]').forEach(i=>i.addEventListener('change',()=>{saveCols(scope);applyCols(scope);}));
});
document.querySelectorAll('[data-col-preset]').forEach(b=>b.addEventListener('click',()=>preset(b.dataset.colPreset,b.dataset.preset)));

document.querySelectorAll('[data-toggle-col-filter]').forEach(btn=>{
    btn.addEventListener('click',()=>{
        const scope = btn.dataset.toggleColFilter;
        const panel = document.querySelector(`[data-col-filter-panel="${scope}"]`);
        if(panel) panel.classList.toggle('d-none');
    });
});

setTimeout(()=>document.querySelectorAll('.alert.show').forEach(el=>el.classList.remove('show')),4000);
</script>
@stop
