@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
<div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:10px;">
    <div>
        <h1 class="m-0 dash-main-title">
            <span class="dash-greeting">Hola, {{ explode(' ', auth()->user()->name)[0] }}</span>
        </h1>
        <small class="text-muted" style="font-size:.78rem;">
            {{ now()->locale('es')->isoFormat('dddd, D [de] MMMM YYYY') }}
            &nbsp;·&nbsp; AXVOS Inventory
        </small>
    </div>
    <div class="d-flex align-items-center" style="gap:8px;">
        <span id="axSystemBadge" class="ax-system-badge">
            <span class="ax-pulse-dot"></span> Sistema activo
        </span>
        <button class="ax-customize-trigger" onclick="axDrawer.open()">
            <i class="fas fa-sliders-h"></i> Personalizar
        </button>
    </div>
</div>
@stop

@section('content')

@php
    $seeTI   = auth()->user()->canAny(['tech.assets.view', 'tech.assets.index', 'tech.assets.create']);
    $seeOtro = auth()->user()->canAny(['assets.view', 'assets.index', 'assets.create']);
    $isAuditor = auth()->user()->hasRole('Auditor');
@endphp

{{-- ═══════════════════════════════════════════════════════════
     BARRA DE FILTROS GLOBALES
══════════════════════════════════════════════════════════════ --}}
<div class="ax-global-filter mb-2" id="axGlobalFilter">
    {{-- Domain pills --}}
    <div class="ax-gf-domain">
        <button class="ax-domain-pill active" data-domain="all"  onclick="axDash.setDomain('all',this)">Todo</button>
        @if($seeTI)
        <button class="ax-domain-pill" data-domain="ti"   onclick="axDash.setDomain('ti',this)">TI</button>
        @endif
        @if($seeOtro)
        <button class="ax-domain-pill" data-domain="otro" onclick="axDash.setDomain('otro',this)">Otros</button>
        @endif
    </div>
    {{-- Filtros --}}
    <div class="ax-gf-filters">
        <select class="ax-gf-select" id="gfBranch" onchange="axDash.setFilter('branchId',this.value)" title="Sucursal">
            <option value="">Todas las sucursales</option>
            @foreach($branches as $b)
            <option value="{{ $b->id }}">{{ $b->name }}{{ $b->city ? ' — '.$b->city : '' }}</option>
            @endforeach
        </select>
        <select class="ax-gf-select" id="gfStatus" onchange="axDash.setFilter('statusName',this.value)" title="Estado">
            <option value="">Todos los estados</option>
            @foreach($statuses as $s)
            <option value="{{ $s->name }}">{{ $s->name }}</option>
            @endforeach
        </select>
        <select class="ax-gf-select" id="gfType" onchange="axDash.setFilter('typeId',this.value)" title="Tipo de activo">
            <option value="">Todos los tipos</option>
            @foreach($assetTypes as $t)
            <option value="{{ $t->id }}">[{{ $t->category }}] {{ $t->name }}</option>
            @endforeach
        </select>
        <input type="date" class="ax-gf-date" id="gfDateFrom" onchange="axDash.setFilter('dateFrom',this.value)" title="Desde">
        <input type="date" class="ax-gf-date" id="gfDateTo"   onchange="axDash.setFilter('dateTo',this.value)"   title="Hasta">
        <button class="ax-gf-clear" id="axGfClear" onclick="axDash.clearAll()" style="display:none;" title="Limpiar filtros">
            <i class="fas fa-times"></i> Limpiar
        </button>
    </div>
    {{-- Badge de filtros activos --}}
    <span class="ax-gf-badge" id="axGfBadge" style="display:none;">0</span>
</div>

{{-- ═══════════════════════════════════════════════════════════
     BARRA DE VISTAS CONFIGURABLES
══════════════════════════════════════════════════════════════ --}}
<div class="ax-views-bar mb-3" id="axViewsBar">
    <div class="ax-vb-left">
        <button class="ax-view-pill active" data-view="general"   onclick="axDash.applyView('general',this)"><i class="fas fa-th-large"></i> General</button>
        @if($seeTI)
        <button class="ax-view-pill"        data-view="ti"        onclick="axDash.applyView('ti',this)"><i class="fas fa-laptop"></i> TI</button>
        @endif
        @if($seeOtro)
        <button class="ax-view-pill"        data-view="otros"     onclick="axDash.applyView('otros',this)"><i class="fas fa-boxes"></i> Otros</button>
        @endif
        @if($isAuditor || auth()->user()->canAny(['admin.all','auditor.view']))
        <button class="ax-view-pill"        data-view="auditoria" onclick="axDash.applyView('auditoria',this)"><i class="fas fa-search"></i> Auditoría</button>
        @endif
        <span id="axCustomViewPills"></span>
    </div>
    <div class="ax-vb-right">
        <span class="ax-auditor-badge"><i class="fas fa-eye"></i> Modo auditoría</span>
        <button class="ax-vb-save" onclick="axDash.promptSaveView()" title="Guardar vista actual"><i class="fas fa-bookmark"></i> Guardar vista</button>
    </div>
</div>

{{-- Barra de carga fija (top) --}}
<div class="ax-loading-bar" id="axLoadingBar"></div>

{{-- ═══════════════════════════════════════════════════════════
     KPI STRIP — Métricas clave con ícono circular
══════════════════════════════════════════════════════════════ --}}
<div class="ax-kpi-row mb-4" id="widgetKpis">

    <div class="ax-kpi" id="kpi-total">
        <div class="ax-kpi-icon" style="--kpi-c:#00b4d8;">
            <i class="fas fa-boxes"></i>
        </div>
        <div class="ax-kpi-body">
            <span class="ax-kpi-val">{{ $totalAssets }}</span>
            <span class="ax-kpi-lbl">Total Activos</span>
        </div>
    </div>

    @can('tech.assets.view')
    <a href="{{ route('tech.assets.index') }}" class="ax-kpi ax-kpi-link" id="kpi-ti">
        <div class="ax-kpi-icon" style="--kpi-c:#1d4ed8;">
            <i class="fas fa-laptop"></i>
        </div>
        <div class="ax-kpi-body">
            <span class="ax-kpi-val">{{ $tiAssets }}</span>
            <span class="ax-kpi-lbl">Activos TI</span>
        </div>
    </a>

    <a href="{{ route('assets.index') }}" class="ax-kpi ax-kpi-link" id="kpi-otro">
        <div class="ax-kpi-icon" style="--kpi-c:#d97706;">
            <i class="fas fa-chair"></i>
        </div>
        <div class="ax-kpi-body">
            <span class="ax-kpi-val">{{ $otroAssets }}</span>
            <span class="ax-kpi-lbl">Otros Activos</span>
        </div>
    </a>

    <a href="{{ route('tech.assignments.index') }}" class="ax-kpi ax-kpi-link" id="kpi-asgn">
        <div class="ax-kpi-icon" style="--kpi-c:#16a34a;">
            <i class="fas fa-user-check"></i>
        </div>
        <div class="ax-kpi-body">
            <span class="ax-kpi-val">{{ $activeAssignments }}</span>
            <span class="ax-kpi-lbl">Asign. TI</span>
        </div>
    </a>
    @endcan

    <div class="ax-kpi" id="kpi-asgno">
        <div class="ax-kpi-icon" style="--kpi-c:#7c3aed;">
            <i class="fas fa-clipboard-list"></i>
        </div>
        <div class="ax-kpi-body">
            <span class="ax-kpi-val">{{ $otroActiveAssignments }}</span>
            <span class="ax-kpi-lbl">Asign. Otros</span>
        </div>
    </div>

    <div class="ax-kpi" id="kpi-loans">
        <div class="ax-kpi-icon" style="--kpi-c:#0891b2;">
            <i class="fas fa-exchange-alt"></i>
        </div>
        <div class="ax-kpi-body">
            <span class="ax-kpi-val">{{ $activeLoans }}</span>
            <span class="ax-kpi-lbl">Préstamos</span>
        </div>
    </div>

    @if($overdueLoans > 0)
    <div class="ax-kpi ax-kpi-alert">
        <div class="ax-kpi-icon" style="--kpi-c:#dc2626;">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="ax-kpi-body">
            <span class="ax-kpi-val" style="color:#dc2626;">{{ $overdueLoans }}</span>
            <span class="ax-kpi-lbl">Vencidos</span>
        </div>
    </div>
    @elseif($dueSoonLoans > 0)
    <div class="ax-kpi ax-kpi-warn">
        <div class="ax-kpi-icon" style="--kpi-c:#d97706;">
            <i class="fas fa-clock"></i>
        </div>
        <div class="ax-kpi-body">
            <span class="ax-kpi-val" style="color:#d97706;">{{ $dueSoonLoans }}</span>
            <span class="ax-kpi-lbl">Por vencer</span>
        </div>
    </div>
    @endif

    @can('collaborators.index')
    <a href="{{ route('collaborators.index') }}" class="ax-kpi ax-kpi-link" id="kpi-collab">
        <div class="ax-kpi-icon" style="--kpi-c:#374151;">
            <i class="fas fa-users"></i>
        </div>
        <div class="ax-kpi-body">
            <span class="ax-kpi-val">{{ $totalCollaborators }}</span>
            <span class="ax-kpi-lbl">Colaboradores</span>
        </div>
    </a>
    @endcan

</div>

{{-- ═══════════════════════════════════════════════════════════
     FILA CENTRAL — Gráficas + Acciones Rápidas
══════════════════════════════════════════════════════════════ --}}
<div class="row mb-4" id="widgetCharts">

    {{-- ── Gráfica inteligente con filtros ── --}}
    @can('tech.assets.view')
    <div class="col-lg-7 mb-3 mb-lg-0">
        <div class="ax-widget h-100">

            {{-- Header --}}
            <div class="ax-widget-header">
                <span class="ax-widget-title">
                    <i class="fas fa-chart-pie"></i> Distribución del Inventario
                </span>
                <div class="ax-chart-switcher">
                    {{-- Filter toggle --}}
                    <button class="ax-chart-btn" id="btnFilter"
                            title="Filtros" onclick="axChart.toggleFilters(this)">
                        <i class="fas fa-filter"></i>
                    </button>
                    <div style="width:1px;background:var(--ax-border);margin:4px 2px;"></div>
                    <button class="ax-chart-btn active" id="btnDonut"
                            title="Anillos" onclick="axChart.setType('doughnut',this)">
                        <i class="fas fa-circle-notch"></i>
                    </button>
                    <button class="ax-chart-btn" id="btnBar"
                            title="Barras" onclick="axChart.setType('bar',this)">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>

            {{-- Filtros colapsables --}}
            <div class="ax-chart-filter-bar" id="axChartFilters">
                {{-- Módulo + Agrupar en misma fila --}}
                <div class="ax-filter-row" style="flex-wrap:wrap;gap:12px;">
                    <div style="display:flex;align-items:center;gap:6px;">
                        <span class="ax-filter-lbl">Módulo:</span>
                        <div class="ax-filter-tabs" id="chartDomainTabs">
                            <button class="ax-ft active" data-domain="all"  onclick="axChart.setDomain(this)">Todo</button>
                            <button class="ax-ft"        data-domain="ti"   onclick="axChart.setDomain(this)">TI</button>
                            <button class="ax-ft"        data-domain="otro" onclick="axChart.setDomain(this)">Otros</button>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;">
                        <span class="ax-filter-lbl">Ver:</span>
                        <div class="ax-filter-tabs" id="chartGroupTabs">
                            <button class="ax-ft active" data-group="status"     onclick="axChart.setGroup(this)">Estado</button>
                            <button class="ax-ft"        data-group="assignment" onclick="axChart.setGroup(this)">Asignación</button>
                            <button class="ax-ft"        data-group="modality"   onclick="axChart.setGroup(this)">Modalidad</button>
                        </div>
                    </div>
                </div>
                {{-- Chips de estado --}}
                <div class="ax-filter-row ax-status-chips-row" id="statusChipsRow" style="display:none;align-items:flex-start;">
                    <div id="statusChips" class="ax-status-chips-wrap"></div>
                    <button class="ax-filter-clear-btn" id="statusClearBtn"
                            onclick="axChart.clearStatusFilter()" style="display:none;">
                        <i class="fas fa-times-circle"></i> Todos
                    </button>
                </div>
            </div>

            {{-- Área de gráfica --}}
            <div class="ax-widget-body">
                <div id="chartAreaDonut" class="ax-donut-main-wrap">
                    <div class="ax-donut-main-inner">
                        <canvas id="mainChart"></canvas>
                        <div class="ax-donut-main-center" id="donutMainCenter">
                            <span id="donutCenterVal">—</span>
                            <small id="donutCenterLbl">total</small>
                        </div>
                    </div>
                </div>

                <div id="chartAreaBar" style="display:none;" class="px-3 pb-2 pt-1">
                    <canvas id="mainBarChart"></canvas>
                </div>

                {{-- Leyenda interactiva --}}
                <div id="mainLegend" class="ax-legend-interactive px-3 pb-3"></div>

                <div id="chartNoData" class="ax-chart-nodata" style="display:none;">
                    <i class="fas fa-chart-pie"></i>
                    <span>Sin datos para esta selección</span>
                </div>
            </div>

        </div>
    </div>
    @endcan

    {{-- ── Alertas del sistema ── --}}
    <div class="col-lg-5">
        <div class="ax-widget ax-alerts-widget h-100" id="widgetAlerts">
            <div class="ax-widget-header">
                <span class="ax-widget-title">
                    <i class="fas fa-bell" style="color:#dc2626;"></i> Alertas
                </span>
                @php $alertTotal = $overdueLoans + $dueSoonLoans + $actasPending + $inMaintenance; @endphp
                @if($alertTotal > 0)
                <span class="ax-badge-alert" id="axAlertCount">{{ $alertTotal }}</span>
                @endif
            </div>

            <div id="axAlertsList">

                @if($overdueLoans > 0)
                <div class="ax-alert-item ax-alert-danger" id="axAlertOverdue">
                    <div class="ax-alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="ax-alert-body">
                        <span class="ax-alert-title">Préstamos vencidos</span>
                        <span class="ax-alert-sub">Sin devolver · atención inmediata</span>
                    </div>
                    <span class="ax-alert-val ax-alert-val-danger">{{ $overdueLoans }}</span>
                </div>
                @endif

                @if($dueSoonLoans > 0)
                <div class="ax-alert-item ax-alert-warn" id="axAlertSoon">
                    <div class="ax-alert-icon"><i class="fas fa-clock"></i></div>
                    <div class="ax-alert-body">
                        <span class="ax-alert-title">Vencen pronto</span>
                        <span class="ax-alert-sub">Próximos 7 días</span>
                    </div>
                    <span class="ax-alert-val ax-alert-val-warn">{{ $dueSoonLoans }}</span>
                </div>
                @endif

                @if($actasBorrador > 0)
                <div class="ax-alert-item ax-alert-info" id="axAlertBorrador">
                    <div class="ax-alert-icon"><i class="fas fa-file-alt"></i></div>
                    <div class="ax-alert-body">
                        <span class="ax-alert-title">Actas en borrador</span>
                        <span class="ax-alert-sub">Sin enviar al colaborador</span>
                    </div>
                    <span class="ax-alert-val">{{ $actasBorrador }}</span>
                </div>
                @endif

                @if($actasPendingSign > 0)
                <div class="ax-alert-item ax-alert-warn" id="axAlertPendSign">
                    <div class="ax-alert-icon"><i class="fas fa-pen-alt"></i></div>
                    <div class="ax-alert-body">
                        <span class="ax-alert-title">Actas pendientes de firma</span>
                        <span class="ax-alert-sub">Enviadas / parcialmente firmadas</span>
                    </div>
                    <span class="ax-alert-val ax-alert-val-warn">{{ $actasPendingSign }}</span>
                </div>
                @endif

                @if($inMaintenance > 0)
                <div class="ax-alert-item ax-alert-muted" id="axAlertMaint">
                    <div class="ax-alert-icon"><i class="fas fa-tools"></i></div>
                    <div class="ax-alert-body">
                        <span class="ax-alert-title">En mantenimiento</span>
                        <span class="ax-alert-sub">Activos temporalmente no disponibles</span>
                    </div>
                    <span class="ax-alert-val">{{ $inMaintenance }}</span>
                </div>
                @endif

                @if($alertTotal === 0)
                <div class="ax-alert-empty">
                    <i class="fas fa-check-circle"></i>
                    <span>Sin alertas activas</span>
                </div>
                @endif

            </div>

            {{-- Resumen compacto --}}
            <div class="ax-alerts-footer">
                <div class="ax-af-stat">
                    <span class="ax-af-val" id="afActivos">{{ $totalAssets }}</span>
                    <span class="ax-af-lbl">Total</span>
                </div>
                <div class="ax-af-sep"></div>
                <div class="ax-af-stat">
                    <span class="ax-af-val" id="afTI">{{ $tiAssets }}</span>
                    <span class="ax-af-lbl">TI</span>
                </div>
                <div class="ax-af-sep"></div>
                <div class="ax-af-stat">
                    <span class="ax-af-val" id="afOtro">{{ $otroAssets }}</span>
                    <span class="ax-af-lbl">Otros</span>
                </div>
                <div class="ax-af-sep"></div>
                <div class="ax-af-stat">
                    <span class="ax-af-val" id="afCollab">{{ $totalCollaborators }}</span>
                    <span class="ax-af-lbl">Colab.</span>
                </div>
                <div class="ax-af-sep"></div>
                <div class="ax-af-stat">
                    <span class="ax-af-val" id="afLoans">{{ $activeLoans }}</span>
                    <span class="ax-af-lbl">Préstamos</span>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- ═══════════════════════════════════════════════════════════
     TOP TIPOS DE ACTIVOS — gráfica dinámica
══════════════════════════════════════════════════════════════ --}}
<div class="row mb-4" id="widgetTypes">
    <div class="col-12">
        <div class="ax-widget">
            <div class="ax-widget-header">
                <span class="ax-widget-title"><i class="fas fa-tag"></i> Top Tipos de Activos</span>
                <div style="display:flex;align-items:center;gap:8px;">
                    <div class="ax-filter-tabs" id="typesCatTabs">
                        <button class="ax-ft active" data-cat="ti"   onclick="axTypesChart.setCat('ti',this)">TI</button>
                        <button class="ax-ft"        data-cat="otro" onclick="axTypesChart.setCat('otro',this)">Otros</button>
                    </div>
                    <div style="width:1px;background:var(--ax-border);margin:4px 2px;"></div>
                    <button class="ax-chart-btn active" id="typeBtnBar"   onclick="axTypesChart.setType('bar',this)"      title="Barras"><i class="fas fa-bars"></i></button>
                    <button class="ax-chart-btn"        id="typeBtnDonut" onclick="axTypesChart.setType('doughnut',this)" title="Anillos"><i class="fas fa-circle-notch"></i></button>
                </div>
            </div>
            <div class="ax-widget-body">
                <div id="typesChartWrap" style="padding:12px 18px;">
                    <canvas id="typesChart" style="max-height:200px;"></canvas>
                </div>
                <div id="typesNoData" class="ax-chart-nodata" style="display:none;">
                    <i class="fas fa-tag"></i>
                    <span>Sin datos de tipos</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     PRÉSTAMOS POR VENCER (condicional)
══════════════════════════════════════════════════════════════ --}}
@if($upcomingLoans->isNotEmpty())
<div class="ax-widget mb-4" id="widgetLoans">
    <div class="ax-widget-header">
        <span class="ax-widget-title">
            <i class="fas fa-exchange-alt" style="color:#0891b2;"></i>
            Préstamos Próximos a Vencer
        </span>
        <span class="ax-badge-count">{{ $upcomingLoans->count() }}</span>
    </div>
    <div class="ax-widget-body py-2 px-3">
        <div class="row">
            @foreach($upcomingLoans as $loan)
            @php
                $days       = $loan->daysRemaining();
                $totalDays  = max(1, $loan->start_date->diffInDays($loan->end_date));
                $usedDays   = $loan->start_date->diffInDays(now()->min($loan->end_date));
                $pct        = min(100, round($usedDays / $totalDays * 100));
                $barColor   = $days < 0 ? '#dc2626' : ($pct >= 85 ? '#f97316' : ($pct >= 60 ? '#eab308' : '#16a34a'));
                $badgeText  = $days < 0 ? 'Vencido' : ($days === 0 ? 'Hoy' : "{$days}d");
            @endphp
            <div class="col-md-6 col-lg-4 mb-2">
                <div class="ax-loan-card" style="border-left-color:{{ $barColor }};">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <code style="font-size:.74rem;">{{ $loan->asset->internal_code }}</code>
                            <small class="d-block text-muted" style="font-size:.67rem;">{{ $loan->asset->type?->name }}</small>
                        </div>
                        <span class="ax-loan-badge" style="color:{{ $barColor }};border-color:{{ $barColor }};">{{ $badgeText }}</span>
                    </div>
                    <div style="font-size:.74rem;font-weight:700;color:var(--ax-text,#1e293b);margin-bottom:4px;">
                        <i class="fas fa-user" style="color:#9ca3af;font-size:.6rem;"></i>
                        {{ $loan->collaborator->full_name }}
                    </div>
                    <div class="d-flex justify-content-between mb-2" style="font-size:.66rem;color:#6b7280;">
                        <span>{{ $loan->start_date->format('d/m/Y') }}</span>
                        <span>{{ $loan->end_date->format('d/m/Y') }}</span>
                    </div>
                    <div style="height:3px;background:#e5e7eb;border-radius:4px;overflow:hidden;">
                        <div style="height:100%;width:{{ $pct }}%;background:{{ $barColor }};border-radius:4px;"></div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- ═══════════════════════════════════════════════════════════
     FILA INFERIOR — Timeline actividad + AXI Asistente
══════════════════════════════════════════════════════════════ --}}
<div class="row">

    {{-- Actividad reciente — Timeline --}}
    <div class="col-lg-8 mb-3" id="widgetActivity">
        <div class="ax-widget h-100">
            <div class="ax-widget-header">
                <span class="ax-widget-title"><i class="fas fa-stream"></i> Actividad Reciente</span>
                @can('tech.history.view')
                <a href="{{ route('tech.history.index') }}" class="ax-widget-link">
                    Ver todo <i class="fas fa-arrow-right"></i>
                </a>
                @endcan
            </div>
            <div class="ax-widget-body px-3 py-2">
                @if($recentActivities->isEmpty())
                    <div class="text-center py-4" style="color:var(--ax-text-3,#94a3b8);">
                        <i class="fas fa-inbox fa-2x mb-2 d-block" style="opacity:.3;"></i>
                        <span style="font-size:.78rem;">Sin actividad registrada aún.</span>
                    </div>
                @else
                    <div class="ax-timeline">
                        @foreach($recentActivities->take(7) as $aa)
                        @php
                            $returned = $aa->isReturned();
                            $time = ($returned ? $aa->returned_at : $aa->assigned_at)?->diffForHumans();
                            $collaboratorName = $aa->assignment?->collaborator?->full_name
                                ?? ($aa->assignment?->area?->name ? 'Área: '.$aa->assignment->area->name : null);
                        @endphp
                        <div class="ax-tl-item">
                            <div class="ax-tl-dot {{ $returned ? 'ax-tl-return' : 'ax-tl-assign' }}">
                                <i class="fas {{ $returned ? 'fa-undo' : 'fa-plus' }}"></i>
                            </div>
                            <div class="ax-tl-line"></div>
                            <div class="ax-tl-body">
                                <div class="ax-tl-action">
                                    <span class="ax-tl-tag {{ $returned ? 'ax-tl-tag-return' : 'ax-tl-tag-assign' }}">
                                        {{ $returned ? 'Devolución' : 'Asignación' }}
                                    </span>
                                    <code class="ax-tl-code">{{ $aa->asset->internal_code }}</code>
                                </div>
                                @if($collaboratorName)
                                <div class="ax-tl-who">
                                    @if($aa->assignment?->collaborator)
                                        <a href="{{ route('collaborators.show', $aa->assignment->collaborator) }}" class="ax-tl-who-link">
                                            {{ $collaboratorName }}
                                        </a>
                                    @else
                                        <span>{{ $collaboratorName }}</span>
                                    @endif
                                </div>
                                @endif
                                <span class="ax-tl-time">{{ $time }}</span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- AXI Asistente IA --}}
    <div class="col-lg-4 mb-3" id="widgetAxi">
        <div class="ax-widget ax-axi-widget h-100">
            <div class="ax-widget-header" style="border-bottom-color:rgba(124,58,237,.15);">
                <span class="ax-widget-title" style="color:#7c3aed;">
                    AXI — Asistente
                </span>
                <a href="{{ route('ai.hub') }}" class="ax-widget-link" style="color:#7c3aed;">
                    Chat completo <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <div class="ax-widget-body d-flex flex-column p-3">

                {{-- Avatar AXI --}}
                <div class="ax-axi-avatar-wrap">
                    <div class="ax-axi-avatar">
                        <img src="{{ asset('img/axi/axi-face.png') }}" alt="AXI" />
                        <div class="ax-axi-ring ax-axi-ring-1"></div>
                        <div class="ax-axi-ring ax-axi-ring-2"></div>
                    </div>
                    <div class="ax-axi-status">
                        <p class="ax-axi-name">Hola, soy AXI</p>
                        <p class="ax-axi-sub">¿En qué puedo ayudarte hoy?</p>
                    </div>
                </div>

                {{-- Sugerencias --}}
                <div class="ax-axi-hints mb-3">
                    @foreach([
                        ['fa-boxes',          '¿Cuántos activos TI hay disponibles?'],
                        ['fa-exclamation-triangle', '¿Préstamos vencidos esta semana?'],
                        ['fa-user-check',     '¿Qué tiene asignado el colaborador...'],
                    ] as [$icon, $hint])
                    <button class="ax-axi-hint"
                            onclick="document.getElementById('axiMiniInput').value='{{ $hint }}';document.getElementById('axiMiniInput').focus();">
                        <i class="fas {{ $icon }}"></i>
                        <span>{{ $hint }}</span>
                    </button>
                    @endforeach
                </div>

                {{-- Input mini → redirige al hub --}}
                <form action="{{ route('ai.hub') }}" method="GET" class="mt-auto ax-axi-form">
                    <div class="ax-axi-input-wrap">
                        <input id="axiMiniInput" name="q" type="text"
                               class="ax-axi-input"
                               placeholder="Escribe tu consulta..."
                               autocomplete="off">
                        <button type="submit" class="ax-axi-send">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                    <p class="ax-axi-slogan">Conecta · Controla · Traza</p>
                </form>

            </div>
        </div>
    </div>

</div>

{{-- ═══════════════════════════════════════════════════════════
     DRAWER DE PERSONALIZACIÓN
══════════════════════════════════════════════════════════════ --}}
<div class="ax-drawer-overlay" id="axDrawerOverlay" onclick="axDrawer.close()"></div>

<div class="ax-drawer" id="axDrawerPanel">
    <div class="ax-drawer-header">
        <h6><i class="fas fa-sliders-h"></i> Personalizar Vista</h6>
        <button class="ax-drawer-close" onclick="axDrawer.close()">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="ax-drawer-tabs" style="overflow-x:auto;white-space:nowrap;">
        <button class="ax-drawer-tab active" data-tab="appearance" onclick="axDrawer.tab(this)">Apariencia</button>
        <button class="ax-drawer-tab" data-tab="views"      onclick="axDrawer.tab(this)">Vistas</button>
        <button class="ax-drawer-tab" data-tab="charts"     onclick="axDrawer.tab(this)">Gráficas</button>
        <button class="ax-drawer-tab" data-tab="modules"    onclick="axDrawer.tab(this)">Módulos</button>
        <button class="ax-drawer-tab" data-tab="widgets"    onclick="axDrawer.tab(this)">Widgets</button>
    </div>

    <div class="ax-drawer-body">

        {{-- ══ Tab: Vistas ══ --}}
        <div id="tabViews" class="ax-drawer-tab-content" style="display:none;">

            <div class="ax-panel-section">
                <div class="ax-panel-label">Vistas predefinidas</div>
                <div style="display:flex;flex-direction:column;gap:5px;">
                    <button class="ax-preset-btn" onclick="axDash.applyView('general');axDrawer.close();">
                        <i class="fas fa-th-large mr-1"></i> General — Todo el inventario
                    </button>
                    <button class="ax-preset-btn" onclick="axDash.applyView('ti');axDrawer.close();">
                        <i class="fas fa-laptop mr-1"></i> TI — Solo tecnología
                    </button>
                    <button class="ax-preset-btn" onclick="axDash.applyView('otros');axDrawer.close();">
                        <i class="fas fa-boxes mr-1"></i> Otros — Activos no TI
                    </button>
                    <button class="ax-preset-btn" onclick="axDash.applyView('auditoria');axDrawer.close();">
                        <i class="fas fa-search mr-1"></i> Auditoría — Solo lectura
                    </button>
                </div>
            </div>

            <div class="ax-panel-section">
                <div class="ax-panel-label">Vistas guardadas</div>
                <p style="font-size:.69rem;color:var(--ax-text-2);margin:0 0 10px;">
                    Guarda los filtros activos como una vista reutilizable.
                </p>
                <div id="drawerCustomViews" style="display:flex;flex-direction:column;gap:5px;margin-bottom:10px;"></div>
                <button class="ax-preset-btn" onclick="axDash.promptSaveView()">
                    <i class="fas fa-plus mr-1"></i> Guardar vista actual
                </button>
            </div>

        </div>

        {{-- ══ Tab: Apariencia ══ --}}
        <div id="tabAppearance" class="ax-drawer-tab-content">

            <div class="ax-panel-section">
                <div class="ax-panel-label">Color principal del sistema</div>
                <p style="font-size:.69rem;color:var(--ax-text-2);margin:0 0 8px;">
                    Aplica a todos los botones, íconos y acentos de la interfaz.
                </p>
                <div class="ax-color-grid" id="axColorGrid">
                    <button class="ax-swatch" data-color="#00b4d8" style="background:#00b4d8" title="Cyan AXVOS"></button>
                    <button class="ax-swatch" data-color="#1d4ed8" style="background:#1d4ed8" title="Azul"></button>
                    <button class="ax-swatch" data-color="#7c3aed" style="background:#7c3aed" title="Violeta"></button>
                    <button class="ax-swatch" data-color="#059669" style="background:#059669" title="Verde"></button>
                    <button class="ax-swatch" data-color="#dc2626" style="background:#dc2626" title="Rojo"></button>
                    <button class="ax-swatch" data-color="#d97706" style="background:#d97706" title="Ámbar"></button>
                    <button class="ax-swatch" data-color="#0f766e" style="background:#0f766e" title="Teal"></button>
                    <button class="ax-swatch" data-color="#374151" style="background:#374151" title="Grafito"></button>
                    <button class="ax-swatch" data-color="#be185d" style="background:#be185d" title="Rosa"></button>
                    <button class="ax-swatch" data-color="#b45309" style="background:#b45309" title="Naranja"></button>
                </div>
                <div class="d-flex align-items-center mt-2" style="gap:8px;">
                    <input type="color" id="axColorCustom" class="ax-color-picker" value="#00b4d8">
                    <label for="axColorCustom" style="font-size:.71rem;color:var(--ax-text-2);margin:0;">Personalizado</label>
                </div>
            </div>

            <div class="ax-panel-section">
                <div class="ax-panel-label">Modo de visualización</div>
                <div class="ax-mode-btns">
                    <button class="ax-mode-btn active" id="modeLightBtn" onclick="axDrawer.setMode('light')">
                        <i class="fas fa-sun"></i> Claro
                    </button>
                    <button class="ax-mode-btn" id="modeDarkBtn" onclick="axDrawer.setMode('dark')">
                        <i class="fas fa-moon"></i> Oscuro
                    </button>
                </div>
            </div>

            <div class="ax-panel-section">
                <div class="ax-panel-label">Presets rápidos</div>
                <div style="display:flex;flex-direction:column;gap:5px;">
                    @foreach([
                        ['cyan-light',  '#00b4d8', 'AXVOS Original (Cyan)'],
                        ['navy-dark',   '#1d4ed8', 'Azul Profundo — Oscuro'],
                        ['violet-dark', '#7c3aed', 'Violeta Tech — Oscuro'],
                        ['green-light', '#059669', 'Verde Corporativo'],
                    ] as [$preset, $color, $label])
                    <button class="ax-preset-btn" onclick="axDrawer.applyPreset('{{ $preset }}')">
                        <span class="ax-preset-dot" style="background:{{ $color }};"></span>
                        {{ $label }}
                    </button>
                    @endforeach
                </div>
            </div>

        </div>

        {{-- ══ Tab: Gráficas ══ --}}
        <div id="tabCharts" class="ax-drawer-tab-content" style="display:none;">

            <div class="ax-panel-section">
                <div class="ax-panel-label">Colores de los estados</div>
                <p style="font-size:.69rem;color:var(--ax-text-2);margin:0 0 10px;">
                    Cambia el color de cada estado en los anillos y barras.
                </p>
                <div id="chartColorPickers">
                    @php
                    $statusDefaults = [
                        'Disponible'   => '#16a34a',
                        'Asignado'     => '#1d4ed8',
                        'Mantenimiento'=> '#d97706',
                        'En Garantía'  => '#0ea5e9',
                        'En Traslado'  => '#0891b2',
                        'En Bodega'    => '#64748b',
                        'Préstamo'     => '#7c3aed',
                        'Baja'         => '#dc2626',
                        'Donado'       => '#374151',
                        'Vendido'      => '#111827',
                    ];
                    @endphp
                    @foreach($statusDefaults as $status => $color)
                    <div class="ax-status-color-row">
                        <span class="ax-status-dot" id="sdot_{{ Str::slug($status) }}" style="background:{{ $color }};"></span>
                        <span class="ax-status-name">{{ $status }}</span>
                        <input type="color"
                               class="ax-color-picker ax-status-color-input"
                               value="{{ $color }}"
                               data-status="{{ $status }}"
                               title="{{ $status }}"
                               onchange="axChart.setStatusColor('{{ $status }}', this.value)">
                    </div>
                    @endforeach
                </div>
                <button class="ax-preset-btn mt-2" onclick="axChart.resetColors()">
                    <i class="fas fa-undo mr-1"></i> Restablecer colores
                </button>
            </div>

            <div class="ax-panel-section">
                <div class="ax-panel-label">Estilo de barras</div>
                <div class="ax-mode-btns">
                    <button class="ax-mode-btn active" id="barStyleNormal"  onclick="axChart.setBarStyle('normal',this)">
                        <i class="fas fa-bars"></i> Normal
                    </button>
                    <button class="ax-mode-btn" id="barStyleGradient" onclick="axChart.setBarStyle('gradient',this)">
                        <i class="fas fa-paint-brush"></i> Gradiente
                    </button>
                </div>
            </div>

        </div>

        {{-- ══ Tab: Módulos ══ --}}
        <div id="tabModules" class="ax-drawer-tab-content" style="display:none;">

            <div class="ax-panel-section">
                <div class="ax-panel-label">Modo de color por módulo</div>
                <p style="font-size:.69rem;color:var(--ax-text-2);margin:0 0 10px;">
                    "Unificado" usa el color principal del sistema en todos los módulos.
                    "Por módulo" te permite asignar un color diferente a cada sección.
                </p>
                <div class="ax-mode-btns mb-3">
                    <button class="ax-mode-btn active" id="modUnifiedBtn" onclick="axDrawer.setModuleMode('unified')">
                        <i class="fas fa-link"></i> Unificado
                    </button>
                    <button class="ax-mode-btn" id="modCustomBtn" onclick="axDrawer.setModuleMode('custom')">
                        <i class="fas fa-palette"></i> Por módulo
                    </button>
                </div>
            </div>

            <div id="modCustomSection" style="display:none;">
                <div class="ax-panel-section">
                    <div class="ax-panel-label">TI — Colores por módulo</div>
                    @foreach([
                        ['ti-assets',      'fa-laptop',     '/tech/assets',      'Activos TI'],
                        ['ti-assignments',  'fa-user-check', '/tech/assignments',  'Asignaciones TI'],
                        ['ti-loans',       'fa-handshake',  '/tech/loans',       'Préstamos TI'],
                        ['ti-disposals',   'fa-ban',        '/tech/disposals',   'Bajas TI'],
                    ] as [$key, $icon, $path, $label])
                    <div class="ax-module-color-row">
                        <div class="ax-mc-info">
                            <i class="fas {{ $icon }}" style="width:14px;opacity:.7;"></i>
                            <span>{{ $label }}</span>
                        </div>
                        <input type="color" class="ax-color-picker ax-module-color-input"
                               data-module="{{ $key }}"
                               value="#00b4d8"
                               title="Color para {{ $label }}"
                               onchange="axDrawer.setModuleColor('{{ $key }}', this.value)">
                    </div>
                    @endforeach
                </div>

                <div class="ax-panel-section">
                    <div class="ax-panel-label">Otros Activos — Colores por módulo</div>
                    @foreach([
                        ['otro-assets',      'fa-boxes',         '/assets',             'Otros Activos'],
                        ['otro-assignments',  'fa-user-tag',      '/assets/assignments', 'Asignaciones Otros'],
                        ['otro-loans',       'fa-handshake',     '/assets/loans',       'Préstamos Otros'],
                        ['otro-disposals',   'fa-trash',         '/assets/disposals',   'Bajas Otros'],
                    ] as [$key, $icon, $path, $label])
                    <div class="ax-module-color-row">
                        <div class="ax-mc-info">
                            <i class="fas {{ $icon }}" style="width:14px;opacity:.7;"></i>
                            <span>{{ $label }}</span>
                        </div>
                        <input type="color" class="ax-color-picker ax-module-color-input"
                               data-module="{{ $key }}"
                               value="#00b4d8"
                               title="Color para {{ $label }}"
                               onchange="axDrawer.setModuleColor('{{ $key }}', this.value)">
                    </div>
                    @endforeach
                </div>

                <div class="ax-panel-section">
                    <div class="ax-panel-label">Admin &amp; AXI</div>
                    @foreach([
                        ['admin', 'fa-shield-alt', '/admin', 'Administración'],
                        ['axi',   'fa-robot',       '/ai',   'AXI Asistente'],
                    ] as [$key, $icon, $path, $label])
                    <div class="ax-module-color-row">
                        <div class="ax-mc-info">
                            <i class="fas {{ $icon }}" style="width:14px;opacity:.7;"></i>
                            <span>{{ $label }}</span>
                        </div>
                        <input type="color" class="ax-color-picker ax-module-color-input"
                               data-module="{{ $key }}"
                               value="#00b4d8"
                               title="Color para {{ $label }}"
                               onchange="axDrawer.setModuleColor('{{ $key }}', this.value)">
                    </div>
                    @endforeach
                </div>

                <button class="ax-preset-btn" onclick="axDrawer.resetModuleColors()">
                    <i class="fas fa-undo mr-1"></i> Restablecer todos los módulos
                </button>
            </div>

        </div>

        {{-- ══ Tab: Widgets ══ --}}
        <div id="tabWidgets" class="ax-drawer-tab-content" style="display:none;">

            <div class="ax-panel-section">
                <div class="ax-panel-label">Mostrar / ocultar widgets</div>
                @foreach([
                    ['kpis',     'fa-tachometer-alt', 'Métricas (KPIs)'],
                    ['charts',   'fa-chart-pie',      'Gráficas de Inventario'],
                    ['loans',    'fa-exchange-alt',   'Préstamos por Vencer'],
                    ['activity', 'fa-stream',         'Actividad Reciente'],
                    ['axi',      'fa-robot',          'AXI Asistente'],
                ] as [$id, $icon, $label])
                <div class="ax-widget-toggle">
                    <span><i class="fas {{ $icon }} mr-2" style="width:14px;opacity:.65;"></i>{{ $label }}</span>
                    <label class="ax-switch">
                        <input type="checkbox" checked
                               onchange="axDrawer.toggleWidget('{{ $id }}', this.checked)"
                               data-widget="{{ $id }}">
                        <span class="ax-switch-slider"></span>
                    </label>
                </div>
                @endforeach
            </div>

            <div class="ax-panel-section">
                <div class="ax-panel-label">KPIs visibles</div>
                <p style="font-size:.69rem;color:var(--ax-text-2);margin:0 0 8px;">
                    Activa o desactiva cada métrica individual.
                </p>
                @foreach([
                    ['kpi-total',  'fa-boxes',          'Total Activos'],
                    ['kpi-ti',     'fa-laptop',         'Activos TI'],
                    ['kpi-otro',   'fa-chair',          'Otros Activos'],
                    ['kpi-asgn',   'fa-user-check',     'Asignaciones TI'],
                    ['kpi-asgno',  'fa-clipboard-list', 'Asignaciones Otros'],
                    ['kpi-loans',  'fa-exchange-alt',   'Préstamos'],
                    ['kpi-collab', 'fa-users',          'Colaboradores'],
                ] as [$id, $icon, $label])
                <div class="ax-widget-toggle">
                    <span style="font-size:.75rem;"><i class="fas {{ $icon }} mr-2" style="width:14px;opacity:.55;"></i>{{ $label }}</span>
                    <label class="ax-switch">
                        <input type="checkbox" checked
                               onchange="axDrawer.toggleKpi('{{ $id }}', this.checked)"
                               data-kpi="{{ $id }}">
                        <span class="ax-switch-slider"></span>
                    </label>
                </div>
                @endforeach
            </div>

        </div>

    </div>
</div>

@stop

@section('css')
@include('partials.hub-css')
<style>
/* ── Cabecera dashboard ──────────────────────────────────────── */
.dash-main-title { font-size: 1.3rem; font-weight: 800; color: var(--ax-text, #1e293b); line-height: 1.1; }
.dash-greeting   { font-size: 1.25rem; }

.ax-customize-trigger {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    background: var(--ax-surface, #fff);
    border: 1.5px solid var(--ax-p, #00b4d8);
    border-radius: 20px;
    color: var(--ax-p, #00b4d8) !important;
    font-size: .74rem;
    font-weight: 700;
    cursor: pointer;
    transition: background .15s, color .15s, box-shadow .15s;
    text-decoration: none;
}
.ax-customize-trigger:hover {
    background: var(--ax-p, #00b4d8);
    color: #fff !important;
    box-shadow: 0 3px 12px var(--ax-p-glow, rgba(0,180,216,.2));
}

.ax-system-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 11px;
    background: rgba(22,163,74,.08);
    border: 1px solid rgba(22,163,74,.2);
    border-radius: 20px;
    font-size: .7rem;
    font-weight: 600;
    color: #16a34a;
}
.ax-pulse-dot {
    width: 6px; height: 6px;
    border-radius: 50%;
    background: #16a34a;
    display: inline-block;
    animation: axPulse 2s ease infinite;
}
@keyframes axPulse {
    0%,100% { opacity: 1; transform: scale(1); }
    50%      { opacity: .5; transform: scale(.7); }
}

/* ── KPI Strip ───────────────────────────────────────────────── */
.ax-kpi-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.ax-kpi {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 12px 16px;
    background: var(--ax-surface, #fff);
    border: 1px solid var(--ax-border, #e5e7eb);
    border-radius: 12px;
    box-shadow: var(--ax-shadow, 0 1px 4px rgba(0,0,0,.06));
    min-width: 110px;
    flex-grow: 1;
    text-decoration: none !important;
    color: var(--ax-text, #1e293b) !important;
    transition: transform .15s, box-shadow .15s;
}
.ax-kpi-link:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px var(--ax-p-glow, rgba(0,180,216,.15));
    text-decoration: none !important;
}
.ax-kpi-alert { border-color: #fca5a5; background: #fff5f5; }
.ax-kpi-warn  { border-color: #fde68a; background: #fffbeb; }

.ax-kpi-icon {
    width: 38px; height: 38px;
    border-radius: 10px;
    background: color-mix(in srgb, var(--kpi-c) 12%, transparent);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    font-size: 1rem;
    color: var(--kpi-c);
}

.ax-kpi-body { display: flex; flex-direction: column; }
.ax-kpi-val  { font-size: 1.4rem; font-weight: 800; line-height: 1; color: var(--ax-text, #1e293b); }
.ax-kpi-lbl  { font-size: .62rem; color: var(--ax-text-2, #64748b); text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; }

/* ── Widget base ─────────────────────────────────────────────── */
.ax-widget {
    background: var(--ax-surface, #fff);
    border: 1px solid var(--ax-border, #e5e7eb);
    border-radius: 12px;
    box-shadow: var(--ax-shadow, 0 1px 4px rgba(0,0,0,.06));
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.ax-widget-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 18px;
    border-bottom: 1px solid var(--ax-border, #e5e7eb);
    background: var(--ax-surface-2, #f8fafc);
    flex-shrink: 0;
}

.ax-widget-title {
    font-size: .72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: var(--ax-text-2, #64748b);
    display: flex;
    align-items: center;
    gap: 7px;
}
.ax-widget-title i { color: var(--ax-p, #00b4d8); font-size: .78rem; }

.ax-widget-link {
    font-size: .7rem;
    font-weight: 600;
    color: var(--ax-p, #00b4d8) !important;
    text-decoration: none !important;
    display: flex;
    align-items: center;
    gap: 4px;
    transition: gap .15s;
}
.ax-widget-link:hover { gap: 6px; }

.ax-widget-body { flex: 1; overflow: hidden; }

/* ── Chart switcher ──────────────────────────────────────────── */
.ax-chart-switcher { display: flex; gap: 3px; }
.ax-chart-btn {
    width: 28px; height: 28px;
    border-radius: 7px;
    border: 1.5px solid var(--ax-border, #e5e7eb);
    background: var(--ax-surface, #fff);
    color: var(--ax-text-2, #64748b);
    font-size: .76rem;
    cursor: pointer;
    transition: all .15s;
    display: flex; align-items: center; justify-content: center;
}
.ax-chart-btn:hover { border-color: var(--ax-p, #00b4d8); color: var(--ax-p, #00b4d8); }
.ax-chart-btn.active { background: var(--ax-p, #00b4d8); border-color: var(--ax-p, #00b4d8); color: #fff; }

/* ── Barra de filtros de gráfica (colapsable) ────────────────── */
.ax-chart-filter-bar {
    max-height: 0;
    overflow: hidden;
    transition: max-height .22s ease, padding .22s ease;
    background: var(--ax-surface-2, #f8fafc);
    border-bottom: 0px solid var(--ax-border, #e5e7eb);
    display: flex;
    flex-direction: column;
    gap: 7px;
    padding: 0 14px;
}
.ax-chart-filter-bar.ax-filter-open {
    max-height: 200px;
    padding: 10px 14px 8px;
    border-bottom-width: 1px;
}
.ax-filter-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.ax-filter-lbl {
    font-size: .62rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: var(--ax-text-3, #9ca3af);
    white-space: nowrap;
}
.ax-filter-tabs { display: flex; gap: 3px; flex-wrap: wrap; }
.ax-ft {
    padding: 2px 9px;
    border-radius: 20px;
    border: 1.5px solid var(--ax-border, #e2e8f0);
    background: var(--ax-surface, #fff);
    font-size: .68rem;
    font-weight: 600;
    color: var(--ax-text-2, #64748b);
    cursor: pointer;
    transition: all .14s;
    white-space: nowrap;
}
.ax-ft:hover { border-color: var(--ax-p, #00b4d8); color: var(--ax-p, #00b4d8); }
.ax-ft.active {
    background: var(--ax-p, #00b4d8);
    border-color: var(--ax-p, #00b4d8);
    color: #fff;
}
/* Badge de filtros activos en el botón */
.ax-filter-badge {
    position: absolute;
    top: -4px; right: -4px;
    width: 14px; height: 14px;
    background: var(--ax-danger, #dc2626);
    color: #fff;
    border-radius: 50%;
    font-size: .55rem;
    font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    pointer-events: none;
}
.ax-chart-btn { position: relative; }

/* ── Donut principal (compacto) ──────────────────────────────── */
.ax-donut-main-wrap {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 14px 10px 6px;
}
.ax-donut-main-inner {
    position: relative;
    width: 156px; height: 156px;
    display: flex; align-items: center; justify-content: center;
}
.ax-donut-main-inner canvas {
    width: 156px !important; height: 156px !important;
}
.ax-donut-main-center {
    position: absolute;
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    pointer-events: none;
    text-align: center;
}
#donutCenterVal {
    font-size: 1.7rem;
    font-weight: 900;
    color: var(--ax-text, #1e293b);
    line-height: 1;
    display: block;
}
#donutCenterLbl {
    font-size: .58rem;
    color: var(--ax-text-3, #9ca3af);
    text-transform: uppercase;
    letter-spacing: .05em;
}

/* ── Sin datos ───────────────────────────────────────────────── */
.ax-chart-nodata {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    color: var(--ax-text-3, #9ca3af);
    gap: 8px;
}
.ax-chart-nodata i { font-size: 2rem; opacity: .25; }
.ax-chart-nodata span { font-size: .78rem; }

/* ── Leyenda interactiva ─────────────────────────────────────── */
.ax-legend-interactive {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 8px;
    justify-content: center;
    padding-bottom: 10px !important;
}
.ax-legend-item-x {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 8px;
    border-radius: 20px;
    background: var(--ax-surface-2, #f8fafc);
    border: 1px solid var(--ax-border, #e5e7eb);
    cursor: pointer;
    transition: background .12s, border-color .12s;
    font-size: .68rem;
}
.ax-legend-item-x:hover { background: var(--ax-p-bg, rgba(0,180,216,.08)); border-color: var(--ax-p-border, rgba(0,180,216,.2)); }
.ax-legend-item-x.ax-legend-isolated { border-color: var(--ax-p); background: var(--ax-p-bg); }
.ax-legend-dot-x  { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
.ax-legend-name   { color: var(--ax-text, #374151); font-weight: 600; }
.ax-legend-count  { color: var(--ax-text, #374151); font-weight: 700; font-size: .72rem; margin-left: 1px; }
.ax-legend-pct    { color: var(--ax-text-3, #9ca3af); font-size: .63rem; }

/* ── Status filter chips ─────────────────────────────────────── */
.ax-status-chips-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    flex: 1;
}
.ax-status-chip {
    padding: 2px 9px;
    border-radius: 20px;
    border: 1.5px solid;
    font-size: .68rem;
    font-weight: 600;
    cursor: pointer;
    transition: all .13s;
    white-space: nowrap;
    background: transparent;
    opacity: .55;
}
.ax-status-chip.active {
    opacity: 1;
    color: #fff !important;
}
.ax-status-chip:not(.active):hover { opacity: .8; }
.ax-filter-clear-btn {
    padding: 2px 9px;
    border-radius: 20px;
    border: 1.5px solid var(--ax-border, #e2e8f0);
    background: var(--ax-surface-2, #f8fafc);
    font-size: .68rem;
    font-weight: 600;
    color: var(--ax-text-2, #64748b);
    cursor: pointer;
    white-space: nowrap;
    margin-left: 4px;
    flex-shrink: 0;
    transition: all .13s;
}
.ax-filter-clear-btn:hover { background: var(--ax-border); }

/* ── Leyenda vieja (keep para compatibilidad) ────────────────── */
.ax-legend { display: flex; flex-wrap: wrap; justify-content: center; gap: 2px 6px; }
.ax-legend-item { display: inline-flex; align-items: center; gap: 3px; font-size: .62rem; color: var(--ax-text, #374151); }
.ax-legend-dot  { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }

/* ── Colores de estado en el drawer ─────────────────────────── */
.ax-status-color-row {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 5px 0;
    border-bottom: 1px solid var(--ax-border, #e5e7eb);
    font-size: .75rem;
    color: var(--ax-text, #374151);
}
.ax-status-color-row:last-child { border-bottom: none; }
.ax-status-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.ax-status-name { flex: 1; }

/* ── Módulo colores en el drawer ─────────────────────────────── */
.ax-module-color-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 6px 0;
    border-bottom: 1px solid var(--ax-border, #e5e7eb);
    font-size: .75rem;
    color: var(--ax-text, #374151);
}
.ax-module-color-row:last-child { border-bottom: none; }
.ax-mc-info { display: flex; align-items: center; gap: 7px; }

/* ── Acciones rápidas ────────────────────────────────────────── */
.ax-action-card {
    display: flex; align-items: center; gap: 9px;
    padding: 10px 12px; border-radius: 10px;
    color: #fff !important; text-decoration: none !important;
    font-size: .8rem; transition: transform .15s, box-shadow .15s;
    width: 100%;
}
.ax-action-card:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,.2); }
.ax-action-card i { font-size: 1.2rem; flex-shrink: 0; opacity: .9; }
.ax-action-card strong { display: block; font-size: .8rem; line-height: 1.15; }
.ax-action-card small  { font-size: .67rem; opacity: .85; }
.ax-action-primary { background: linear-gradient(135deg, #0d1b2a, #1d4ed8); }
.ax-action-success { background: linear-gradient(135deg, #065f46, #059669); }

/* Píldoras secundarias */
.ax-pill-row { display: flex; flex-wrap: wrap; gap: 5px; }
.ax-pill {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 4px 11px; border-radius: 20px;
    background: var(--ax-surface-2, #f1f5f9);
    color: var(--ax-text, #374151) !important;
    font-size: .7rem; font-weight: 600;
    text-decoration: none !important;
    border: 1px solid var(--ax-border, #e2e8f0);
    transition: background .15s, border-color .15s, color .15s;
    white-space: nowrap;
}
.ax-pill:hover {
    background: var(--ax-p-bg, rgba(0,180,216,.08));
    border-color: var(--ax-p-border, rgba(0,180,216,.25));
    color: var(--ax-p, #00b4d8) !important;
}
.ax-pill i { font-size: .62rem; }

/* ── Estado sistema ──────────────────────────────────────────── */
.ax-system-card {
    background: var(--ax-surface, #fff);
    border: 1px solid var(--ax-border, #e5e7eb);
    border-radius: 10px;
    padding: 12px 14px;
    box-shadow: var(--ax-shadow, 0 1px 4px rgba(0,0,0,.06));
}
.ax-sys-label { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--ax-text-2, #64748b); }
.ax-sys-badge { font-size: .67rem; font-weight: 600; color: #16a34a; display: flex; align-items: center; }
.ax-sys-row   { display: flex; justify-content: space-between; font-size: .72rem; color: var(--ax-text-2, #64748b); padding: 3px 0; }
.ax-sys-row strong { color: var(--ax-text, #1e293b); font-weight: 700; }

/* ── Préstamos ───────────────────────────────────────────────── */
.ax-badge-count {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 20px; height: 20px; padding: 0 5px;
    background: var(--ax-p-bg, rgba(0,180,216,.1));
    color: var(--ax-p, #0891b2);
    font-size: .67rem; font-weight: 700;
    border-radius: 10px;
    border: 1px solid var(--ax-p-border, rgba(0,180,216,.2));
}
.ax-loan-card {
    background: var(--ax-surface, #fff);
    border: 1px solid var(--ax-border, #e5e7eb);
    border-left: 3px solid;
    border-radius: 9px;
    padding: 10px 12px;
    box-shadow: var(--ax-shadow, 0 1px 3px rgba(0,0,0,.05));
}
.ax-loan-badge {
    display: inline-block; padding: 2px 7px;
    border: 1px solid; border-radius: 6px;
    font-size: .64rem; font-weight: 700;
}

/* ── Timeline actividad ─────────────────────────────────────── */
.ax-timeline { display: flex; flex-direction: column; padding: 6px 0; }

.ax-tl-item {
    display: grid;
    grid-template-columns: 28px 2px 1fr;
    grid-template-rows: auto;
    gap: 0 8px;
    padding: 5px 0;
    align-items: start;
}

.ax-tl-dot {
    width: 28px; height: 28px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: .6rem;
    flex-shrink: 0;
    grid-column: 1;
    grid-row: 1;
    z-index: 1;
}
.ax-tl-assign { background: rgba(0,180,216,.1); color: var(--ax-p, #00b4d8); border: 1.5px solid rgba(0,180,216,.2); }
.ax-tl-return { background: rgba(100,116,139,.08); color: #64748b; border: 1.5px solid rgba(100,116,139,.15); }

.ax-tl-line {
    width: 2px;
    background: var(--ax-border, #e5e7eb);
    grid-column: 2;
    grid-row: 1 / 3;
    margin-left: -1px;
    margin-top: 28px;
    min-height: 14px;
    align-self: stretch;
}
.ax-tl-item:last-child .ax-tl-line { display: none; }

.ax-tl-body {
    grid-column: 3;
    grid-row: 1;
    padding-bottom: 8px;
}

.ax-tl-action { display: flex; align-items: center; gap: 6px; margin-bottom: 2px; }

.ax-tl-tag {
    font-size: .62rem; font-weight: 700;
    padding: 2px 7px; border-radius: 5px;
    text-transform: uppercase; letter-spacing: .03em;
}
.ax-tl-tag-assign { background: rgba(0,180,216,.08); color: var(--ax-p, #00b4d8); }
.ax-tl-tag-return { background: rgba(100,116,139,.08); color: #64748b; }

.ax-tl-code {
    font-size: .72rem;
    background: var(--ax-surface-2, #f1f5f9);
    padding: 1px 5px;
    border-radius: 4px;
    color: var(--ax-text, #374151);
}

.ax-tl-who { font-size: .74rem; font-weight: 700; color: var(--ax-text, #1e293b); margin-bottom: 1px; }
.ax-tl-who-link { color: var(--ax-text, #1e293b) !important; text-decoration: none !important; }
.ax-tl-who-link:hover { color: var(--ax-p, #00b4d8) !important; text-decoration: underline !important; }

.ax-tl-time { font-size: .64rem; color: var(--ax-text-3, #9ca3af); }

/* ── AXI Widget ──────────────────────────────────────────────── */
.ax-axi-widget { border-color: rgba(124,58,237,.15); }

.ax-axi-avatar-wrap {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 14px;
    padding: 12px;
    background: linear-gradient(135deg, rgba(124,58,237,.05) 0%, rgba(124,58,237,.02) 100%);
    border-radius: 10px;
    border: 1px solid rgba(124,58,237,.1);
}

.ax-axi-avatar {
    position: relative;
    width: 56px; height: 56px;
    flex-shrink: 0;
}
.ax-axi-avatar img {
    width: 56px; height: 56px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid rgba(124,58,237,.25);
    position: relative;
    z-index: 2;
}
.ax-axi-ring {
    position: absolute;
    border-radius: 50%;
    border: 1.5px solid rgba(124,58,237,.3);
    top: 50%; left: 50%;
    transform: translate(-50%,-50%);
}
.ax-axi-ring-1 { width: 68px; height: 68px; animation: axiRing 2.5s ease-out infinite; }
.ax-axi-ring-2 { width: 84px; height: 84px; animation: axiRing 2.5s ease-out infinite .6s; }

@keyframes axiRing {
    0%   { opacity: .5; transform: translate(-50%,-50%) scale(.85); }
    100% { opacity: 0;  transform: translate(-50%,-50%) scale(1.3); }
}

.ax-axi-name { font-size: .92rem; font-weight: 800; color: #6d28d9; margin: 0 0 2px; }
.ax-axi-sub  { font-size: .72rem; color: var(--ax-text-2, #64748b); margin: 0; }

/* Hints */
.ax-axi-hints { display: flex; flex-direction: column; gap: 4px; }
.ax-axi-hint {
    display: flex; align-items: center; gap: 8px;
    padding: 7px 10px; border-radius: 8px;
    background: rgba(124,58,237,.04);
    border: 1px solid rgba(124,58,237,.1);
    font-size: .71rem; color: #6d28d9;
    cursor: pointer; text-align: left;
    transition: background .12s, border-color .12s;
    width: 100%;
}
.ax-axi-hint:hover { background: rgba(124,58,237,.09); border-color: rgba(124,58,237,.2); }
.ax-axi-hint i { font-size: .72rem; opacity: .7; flex-shrink: 0; }
.ax-axi-hint span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

/* Input */
.ax-axi-form { display: flex; flex-direction: column; }
.ax-axi-input-wrap { position: relative; display: flex; align-items: center; }
.ax-axi-input {
    width: 100%; padding: 8px 38px 8px 14px;
    border-radius: 20px;
    border: 1.5px solid rgba(124,58,237,.2);
    background: rgba(124,58,237,.03);
    font-size: .74rem; color: var(--ax-text, #374151);
    outline: none;
    transition: border-color .15s, background .15s;
}
.ax-axi-input:focus { border-color: rgba(124,58,237,.5); background: rgba(124,58,237,.06); }
.ax-axi-input::placeholder { color: var(--ax-text-3, #9ca3af); }
.ax-axi-send {
    position: absolute; right: 6px;
    background: none; border: none;
    color: #7c3aed; font-size: .8rem;
    cursor: pointer; padding: 4px;
    transition: color .12s, transform .12s;
    line-height: 1;
}
.ax-axi-send:hover { color: #5b21b6; transform: translateX(1px); }
.ax-axi-slogan {
    text-align: center; font-size: .62rem;
    color: var(--ax-text-3, #9ca3af);
    margin: 5px 0 0; letter-spacing: .04em;
}

/* ── Personalización drawer (estilos adicionales) ────────────── */
.ax-preset-btn {
    display: flex; align-items: center; gap: 8px;
    padding: 8px 12px; border-radius: 8px;
    background: var(--ax-surface-2, #f8fafc);
    border: 1.5px solid var(--ax-border, #e5e7eb);
    font-size: .76rem; font-weight: 600;
    color: var(--ax-text, #1e293b);
    cursor: pointer; width: 100%;
    transition: border-color .15s, background .15s;
    text-align: left;
}
.ax-preset-btn:hover {
    border-color: var(--ax-p, #00b4d8);
    background: var(--ax-p-bg, rgba(0,180,216,.06));
}
.ax-preset-dot {
    width: 14px; height: 14px;
    border-radius: 50%;
    flex-shrink: 0;
    box-shadow: 0 0 0 2px rgba(0,0,0,.08);
}
.ax-color-picker {
    width: 30px; height: 30px;
    border: none; padding: 0;
    border-radius: 50%; cursor: pointer;
    overflow: hidden;
    box-shadow: 0 1px 4px rgba(0,0,0,.15);
}
.ax-color-picker::-webkit-color-swatch-wrapper { padding: 0; }
.ax-color-picker::-webkit-color-swatch { border: none; border-radius: 50%; }

.ax-drawer-tab-content { display: block; }

/* ── Loading bar ─────────────────────────────────────────────── */
.ax-loading-bar {
    position: fixed; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, var(--ax-p,#00b4d8) 0%, rgba(0,180,216,.3) 100%);
    z-index: 9999; transform-origin: left; opacity: 0; pointer-events: none;
}
.ax-loading-bar.ax-loading { animation: axLoadBar 1.1s ease infinite; opacity: 1; }
@keyframes axLoadBar {
    0%   { transform: scaleX(0.05); }
    60%  { transform: scaleX(0.75); }
    100% { transform: scaleX(1); opacity: 0; }
}

/* ── Global filter bar ───────────────────────────────────────── */
.ax-global-filter {
    display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
    padding: 9px 14px;
    background: var(--ax-surface,#fff);
    border: 1px solid var(--ax-border,#e5e7eb);
    border-radius: 12px;
    box-shadow: var(--ax-shadow,0 1px 4px rgba(0,0,0,.06));
    position: relative;
}
.ax-gf-domain {
    display: flex; gap: 4px; flex-shrink: 0;
    padding-right: 10px; border-right: 1px solid var(--ax-border,#e5e7eb);
}
.ax-domain-pill {
    padding: 4px 13px; border-radius: 20px;
    border: 1.5px solid var(--ax-border,#e2e8f0);
    background: var(--ax-surface,#fff);
    font-size: .72rem; font-weight: 700;
    color: var(--ax-text-2,#64748b); cursor: pointer; transition: all .14s; white-space: nowrap;
}
.ax-domain-pill:hover { border-color: var(--ax-p,#00b4d8); color: var(--ax-p,#00b4d8); }
.ax-domain-pill.active { background: var(--ax-p,#00b4d8); border-color: var(--ax-p,#00b4d8); color: #fff; }
.ax-gf-filters { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; flex: 1; }
.ax-gf-select {
    padding: 5px 10px; border-radius: 8px;
    border: 1.5px solid var(--ax-border,#e2e8f0);
    background: var(--ax-surface,#fff); font-size: .72rem;
    color: var(--ax-text,#374151); cursor: pointer; outline: none;
    transition: border-color .14s; min-width: 120px; max-width: 195px;
}
.ax-gf-select:focus { border-color: var(--ax-p,#00b4d8); }
.ax-gf-date {
    padding: 5px 8px; border-radius: 8px;
    border: 1.5px solid var(--ax-border,#e2e8f0);
    background: var(--ax-surface,#fff); font-size: .72rem;
    color: var(--ax-text,#374151); outline: none; cursor: pointer;
    transition: border-color .14s; width: 126px;
}
.ax-gf-date:focus { border-color: var(--ax-p,#00b4d8); }
.ax-gf-clear {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 5px 12px; border-radius: 20px;
    border: 1.5px solid #fca5a5; background: rgba(220,38,38,.05);
    color: #dc2626; font-size: .72rem; font-weight: 600;
    cursor: pointer; white-space: nowrap; transition: all .14s;
}
.ax-gf-clear:hover { background: rgba(220,38,38,.12); }
.ax-gf-badge {
    position: absolute; top: -7px; right: -7px;
    width: 18px; height: 18px;
    background: var(--ax-danger,#dc2626); color: #fff;
    border-radius: 50%; font-size: .6rem; font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    border: 2px solid var(--ax-surface,#fff);
}

/* ── Views bar ───────────────────────────────────────────────── */
.ax-views-bar {
    display: flex; align-items: center;
    justify-content: space-between; gap: 8px; flex-wrap: wrap;
}
.ax-vb-left  { display: flex; align-items: center; gap: 5px; flex-wrap: wrap; }
.ax-vb-right { display: flex; align-items: center; gap: 6px; }
.ax-view-pill {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 5px 14px; border-radius: 20px;
    border: 1.5px solid var(--ax-border,#e2e8f0);
    background: var(--ax-surface,#fff);
    font-size: .72rem; font-weight: 700;
    color: var(--ax-text-2,#64748b); cursor: pointer; transition: all .14s; white-space: nowrap;
}
.ax-view-pill i { font-size: .62rem; }
.ax-view-pill:hover { border-color: var(--ax-p,#00b4d8); color: var(--ax-p,#00b4d8); }
.ax-view-pill.active { background: var(--ax-p,#00b4d8); border-color: var(--ax-p,#00b4d8); color: #fff; }
.ax-view-pill.ax-view-custom { border-style: dashed; background: var(--ax-surface-2,#f8fafc); }
.ax-view-custom.active { border-style: solid; }
.ax-vb-save {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 5px 13px; border-radius: 20px;
    border: 1.5px solid var(--ax-border,#e2e8f0);
    background: var(--ax-surface,#fff);
    font-size: .72rem; font-weight: 600;
    color: var(--ax-text-2,#64748b); cursor: pointer; transition: all .14s;
}
.ax-vb-save:hover { border-color: var(--ax-p,#00b4d8); color: var(--ax-p,#00b4d8); }

/* ── Alerts widget ───────────────────────────────────────────── */
.ax-alerts-widget { border-left: 3px solid #dc2626; }
.ax-badge-alert {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 20px; height: 20px; padding: 0 5px;
    background: rgba(220,38,38,.1); color: #dc2626;
    font-size: .67rem; font-weight: 700;
    border-radius: 10px; border: 1px solid rgba(220,38,38,.2);
}
.ax-alert-item {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 16px; border-bottom: 1px solid var(--ax-border,#e5e7eb);
    transition: background .12s;
}
.ax-alert-item:last-child { border-bottom: none; }
.ax-alert-item:hover { background: var(--ax-surface-2,#f8fafc); }
.ax-alert-icon {
    width: 32px; height: 32px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: .8rem; flex-shrink: 0;
}
.ax-alert-danger .ax-alert-icon { background: rgba(220,38,38,.1);  color: #dc2626; }
.ax-alert-warn   .ax-alert-icon { background: rgba(217,119,6,.1);  color: #d97706; }
.ax-alert-info   .ax-alert-icon { background: rgba(8,145,178,.1);  color: #0891b2; }
.ax-alert-muted  .ax-alert-icon { background: rgba(100,116,139,.1);color: #64748b; }
.ax-alert-body { flex: 1; display: flex; flex-direction: column; }
.ax-alert-title { font-size: .74rem; font-weight: 700; color: var(--ax-text,#1e293b); line-height: 1.2; }
.ax-alert-sub   { font-size: .63rem; color: var(--ax-text-3,#9ca3af); }
.ax-alert-val   { font-size: 1.2rem; font-weight: 800; color: var(--ax-text,#1e293b); min-width: 28px; text-align: right; }
.ax-alert-val-danger { color: #dc2626; }
.ax-alert-val-warn   { color: #d97706; }
.ax-alert-empty {
    display: flex; align-items: center; justify-content: center;
    gap: 8px; padding: 28px; color: #16a34a; font-size: .8rem;
}
.ax-alert-empty i { font-size: 1.4rem; }
.ax-alerts-footer {
    display: flex; align-items: center; justify-content: space-around;
    padding: 10px 16px;
    border-top: 1px solid var(--ax-border,#e5e7eb);
    background: var(--ax-surface-2,#f8fafc);
    margin-top: auto;
}
.ax-af-stat { display: flex; flex-direction: column; align-items: center; gap: 1px; }
.ax-af-val  { font-size: 1.05rem; font-weight: 800; color: var(--ax-text,#1e293b); line-height: 1; }
.ax-af-lbl  { font-size: .57rem; color: var(--ax-text-3,#9ca3af); text-transform: uppercase; letter-spacing: .04em; }
.ax-af-sep  { width: 1px; height: 26px; background: var(--ax-border,#e5e7eb); }

/* ── Auditor mode ────────────────────────────────────────────── */
body.ax-auditor-mode .ax-tl-who-link,
body.ax-auditor-mode .ax-kpi-link,
body.ax-auditor-mode .ax-widget-link,
body.ax-auditor-mode .ax-pill { pointer-events: none; opacity: .65; }
body.ax-auditor-mode .ax-customize-trigger { display: none; }
.ax-auditor-badge {
    display: none; align-items: center; gap: 5px;
    padding: 4px 12px; border-radius: 20px;
    background: rgba(124,58,237,.08); border: 1px solid rgba(124,58,237,.2);
    color: #7c3aed; font-size: .7rem; font-weight: 600;
}
body.ax-auditor-mode .ax-auditor-badge { display: inline-flex; }

/* ── KPI fade on update ──────────────────────────────────────── */
.ax-kpi-val { transition: opacity .2s; }
.ax-kpi-updating { opacity: .3 !important; }
</style>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>
<script>
/* ════════════════════════════════════════════════════════════════
   axDash — Filtros globales y vistas configurables
════════════════════════════════════════════════════════════════ */
const axDash = {
    state: {
        domain:      'all',
        branchId:    '',
        statusName:  '',
        typeId:      '',
        dateFrom:    '',
        dateTo:      '',
        view:        'general',
        auditorMode: false,
    },
    _timer: null,
    _activeCount: 0,

    PRESETS: {
        general:   { domain: 'all',  auditorMode: false },
        ti:        { domain: 'ti',   auditorMode: false },
        otros:     { domain: 'otro', auditorMode: false },
        auditoria: { domain: 'all',  auditorMode: true  },
    },

    setDomain(domain, btn) {
        this.state.domain = domain;
        document.querySelectorAll('.ax-domain-pill').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        this._countActive(); this._saveState(); this._scheduleReload();
    },

    setFilter(key, val) {
        this.state[key] = val;
        this._countActive(); this._saveState(); this._scheduleReload();
    },

    clearAll() {
        this.state.branchId = ''; this.state.statusName = '';
        this.state.typeId   = ''; this.state.dateFrom   = ''; this.state.dateTo = '';
        ['gfBranch','gfStatus','gfType'].forEach(id => { const e = document.getElementById(id); if (e) e.value = ''; });
        ['gfDateFrom','gfDateTo'].forEach(id => { const e = document.getElementById(id); if (e) e.value = ''; });
        this._countActive(); this._saveState(); this._scheduleReload();
    },

    applyView(name, btn) {
        this.state.view = name;
        document.querySelectorAll('.ax-view-pill').forEach(b => b.classList.remove('active'));
        if (btn) {
            btn.classList.add('active');
        } else {
            document.querySelectorAll(`.ax-view-pill[data-view="${name}"]`).forEach(b => b.classList.add('active'));
        }
        const preset = this.PRESETS[name];
        if (preset) {
            this.state.domain      = preset.domain;
            this.state.auditorMode = preset.auditorMode;
            document.querySelectorAll('.ax-domain-pill').forEach(b => {
                b.classList.toggle('active', b.dataset.domain === preset.domain);
            });
        } else {
            const views = this._loadCustomViews();
            const v = views[name];
            if (v) { Object.assign(this.state, v); this._syncUI(); }
        }
        document.body.classList.toggle('ax-auditor-mode', !!this.state.auditorMode);
        this._saveState(); this._scheduleReload();
    },

    promptSaveView() {
        const name = prompt('Nombre para esta vista:', 'Mi vista ' + (Object.keys(this._loadCustomViews()).length + 1));
        if (name && name.trim()) this.saveView(name.trim());
    },

    saveView(name) {
        const views = this._loadCustomViews();
        views[name] = Object.assign({}, this.state);
        localStorage.setItem('axvos_custom_views', JSON.stringify(views));
        this._renderCustomViewPills();
    },

    deleteView(name) {
        const views = this._loadCustomViews();
        delete views[name];
        localStorage.setItem('axvos_custom_views', JSON.stringify(views));
        this._renderCustomViewPills();
    },

    _loadCustomViews() {
        try { return JSON.parse(localStorage.getItem('axvos_custom_views') || '{}'); } catch(e) { return {}; }
    },

    _renderCustomViewPills() {
        const views = this._loadCustomViews();
        const names = Object.keys(views);
        const wrap  = document.getElementById('axCustomViewPills');
        const dWrap = document.getElementById('drawerCustomViews');
        if (wrap) {
            wrap.innerHTML = names.map(n =>
                `<button class="ax-view-pill ax-view-custom" data-view="${n}" onclick="axDash.applyView('${n}',this)">
                    <i class="fas fa-bookmark"></i> ${n}
                 </button>`
            ).join('');
        }
        if (dWrap) {
            dWrap.innerHTML = names.length === 0
                ? '<p style="font-size:.72rem;color:var(--ax-text-3);">Sin vistas guardadas.</p>'
                : names.map(n =>
                    `<div style="display:flex;align-items:center;gap:6px;">
                        <button class="ax-preset-btn" style="flex:1;" onclick="axDash.applyView('${n}');axDrawer.close();">
                            <i class="fas fa-bookmark mr-1"></i> ${n}
                        </button>
                        <button style="padding:6px 9px;border-radius:7px;border:1.5px solid #fca5a5;background:rgba(220,38,38,.05);color:#dc2626;cursor:pointer;font-size:.7rem;"
                                onclick="axDash.deleteView('${n}')" title="Eliminar vista">
                            <i class="fas fa-trash"></i>
                        </button>
                     </div>`
                ).join('');
        }
    },

    _scheduleReload() {
        clearTimeout(this._timer);
        this._timer = setTimeout(() => this._reload(), 380);
    },

    async _reload() {
        this._setLoading(true);
        const p = new URLSearchParams();
        if (this.state.domain     !== 'all') p.set('domain',    this.state.domain);
        if (this.state.branchId)   p.set('branch_id',  this.state.branchId);
        if (this.state.statusName) p.set('status',     this.state.statusName);
        if (this.state.typeId)     p.set('type_id',    this.state.typeId);
        if (this.state.dateFrom)   p.set('date_from',  this.state.dateFrom);
        if (this.state.dateTo)     p.set('date_to',    this.state.dateTo);
        try {
            const res  = await fetch('{{ route("dashboard.data") }}?' + p.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const data = await res.json();
            this._applyData(data);
        } catch(e) { console.warn('axDash reload error', e); }
        this._setLoading(false);
    },

    _applyData(d) {
        const k = d.kpis   || {};
        const a = d.alerts || {};
        const c = d.charts || {};

        // Update KPIs
        const setKpi = (id, val) => {
            if (val === null || val === undefined) return;
            const el = document.querySelector('#' + id + ' .ax-kpi-val');
            if (el) {
                el.classList.add('ax-kpi-updating');
                setTimeout(() => { el.textContent = val; el.classList.remove('ax-kpi-updating'); }, 160);
            }
        };
        setKpi('kpi-total', k.total);
        setKpi('kpi-ti',    k.ti);
        setKpi('kpi-otro',  k.otro);
        setKpi('kpi-asgn',  k.assignments);
        setKpi('kpi-loans', k.loans);

        // Footer stats
        const setAf = (id, val) => { if (val !== null && val !== undefined) { const e = document.getElementById(id); if (e) e.textContent = val; } };
        setAf('afActivos', k.total); setAf('afTI', k.ti); setAf('afOtro', k.otro); setAf('afLoans', k.loans);

        // Charts — mutate const objects so axChart reads fresh data
        if (c.tiByStatus) {
            Object.keys(_tiData).forEach(key => delete _tiData[key]);
            Object.assign(_tiData, c.tiByStatus);
        }
        if (c.otroByStatus) {
            Object.keys(_otroData).forEach(key => delete _otroData[key]);
            Object.assign(_otroData, c.otroByStatus);
        }
        if (c.tiByStatus || c.otroByStatus) {
            axChart.state.statusFilter = [];
            axChart.render();
        }

        // Types chart
        if (c.topTiTypes)   axTypesChart.update('ti',   c.topTiTypes);
        if (c.topOtroTypes) axTypesChart.update('otro', c.topOtroTypes);
    },

    _setLoading(on) {
        const bar = document.getElementById('axLoadingBar');
        if (bar) bar.classList.toggle('ax-loading', on);
    },

    _countActive() {
        let n = 0;
        if (this.state.domain !== 'all') n++;
        if (this.state.branchId)   n++;
        if (this.state.statusName) n++;
        if (this.state.typeId)     n++;
        if (this.state.dateFrom)   n++;
        if (this.state.dateTo)     n++;
        this._activeCount = n;
        const badge = document.getElementById('axGfBadge');
        const clear = document.getElementById('axGfClear');
        if (badge) { badge.textContent = n; badge.style.display = n > 0 ? '' : 'none'; }
        if (clear) clear.style.display = n > 0 ? '' : 'none';
    },

    _saveState() {
        localStorage.setItem('axvos_dash_state', JSON.stringify(this.state));
    },

    _loadState() {
        try {
            const saved = JSON.parse(localStorage.getItem('axvos_dash_state') || '{}');
            Object.assign(this.state, saved);
        } catch(e) {}
    },

    _syncUI() {
        document.querySelectorAll('.ax-domain-pill').forEach(b => {
            b.classList.toggle('active', b.dataset.domain === this.state.domain);
        });
        document.querySelectorAll('.ax-view-pill').forEach(b => {
            b.classList.toggle('active', b.dataset.view === this.state.view);
        });
        const set = (id, val) => { const e = document.getElementById(id); if (e) e.value = val || ''; };
        set('gfBranch',  this.state.branchId);
        set('gfStatus',  this.state.statusName);
        set('gfType',    this.state.typeId);
        set('gfDateFrom',this.state.dateFrom);
        set('gfDateTo',  this.state.dateTo);
        document.body.classList.toggle('ax-auditor-mode', !!this.state.auditorMode);
    },

    init() {
        this._loadState();
        this._syncUI();
        this._countActive();
        this._renderCustomViewPills();
        if (this._activeCount > 0) this._reload();
    }
};

/* ════════════════════════════════════════════════════════════════
   axTypesChart — Top tipos de activos (bar / doughnut)
════════════════════════════════════════════════════════════════ */
const _tiTypesData   = @json($topAssetTypes ?? []);
const _otroTypesData = @json($topOtroTypes  ?? []);
const TYPE_COLORS    = ['#00b4d8','#1d4ed8','#16a34a','#d97706','#7c3aed','#0891b2','#dc2626','#374151'];

const axTypesChart = {
    state: { cat: 'ti', type: 'bar' },
    _chart: null,

    setCat(cat, btn) {
        this.state.cat = cat;
        document.querySelectorAll('#typesCatTabs .ax-ft').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        this.render();
    },

    setType(type, btn) {
        this.state.type = type;
        const bar   = document.getElementById('typeBtnBar');
        const donut = document.getElementById('typeBtnDonut');
        if (bar)   bar.classList.toggle('active',   type === 'bar');
        if (donut) donut.classList.toggle('active', type === 'doughnut');
        this.render();
    },

    getData() {
        const raw    = this.state.cat === 'otro' ? _otroTypesData : _tiTypesData;
        const labels = Object.keys(raw);
        const values = Object.values(raw);
        const colors = labels.map((_, i) => TYPE_COLORS[i % TYPE_COLORS.length]);
        return { labels, values, colors, total: values.reduce((a,b) => a+b, 0) };
    },

    update(cat, newData) {
        const target = cat === 'otro' ? _otroTypesData : _tiTypesData;
        Object.keys(target).forEach(k => delete target[k]);
        Object.assign(target, newData);
        if (this.state.cat === cat) this.render();
    },

    render() {
        const data   = this.getData();
        const noData = document.getElementById('typesNoData');
        const wrap   = document.getElementById('typesChartWrap');
        if (!data.total) {
            if (noData) noData.style.display = '';
            if (wrap)   wrap.style.display   = 'none';
            if (this._chart) { this._chart.destroy(); this._chart = null; }
            return;
        }
        if (noData) noData.style.display = 'none';
        if (wrap)   wrap.style.display   = '';
        if (this._chart) { this._chart.destroy(); this._chart = null; }
        const ctx = document.getElementById('typesChart');
        if (!ctx) return;

        if (this.state.type === 'doughnut') {
            ctx.style.height    = '200px';
            ctx.style.maxHeight = '200px';
            if (wrap) wrap.style.height = '';
            this._chart = new Chart(ctx, {
                type: 'doughnut',
                data: { labels: data.labels, datasets: [{ data: data.values, backgroundColor: data.colors, borderWidth: 2, borderColor: '#fff' }] },
                options: {
                    cutoutPercentage: 58, maintainAspectRatio: false,
                    legend: { display: false },
                    tooltips: {
                        callbacks: { label: (item, d) => { const v = d.datasets[0].data[item.index]; const pct = data.total > 0 ? Math.round(v/data.total*100) : 0; return ` ${d.labels[item.index]}: ${v} (${pct}%)`; } },
                        backgroundColor: 'rgba(13,27,42,.9)', titleFontSize: 10, bodyFontSize: 10, cornerRadius: 5,
                    },
                    animation: { duration: 350 }
                }
            });
        } else {
            const h = Math.max(80, data.labels.length * 26 + 20);
            ctx.style.height    = h + 'px';
            ctx.style.maxHeight = 'none';
            if (wrap) wrap.style.height = (h + 24) + 'px';
            this._chart = new Chart(ctx, {
                type: 'horizontalBar',
                data: { labels: data.labels, datasets: [{ data: data.values, backgroundColor: data.colors.map(c => c + 'dd'), borderColor: data.colors, borderWidth: 1.5, borderSkipped: 'left', barThickness: 16 }] },
                options: {
                    maintainAspectRatio: false, legend: { display: false },
                    layout: { padding: { left: 4, right: 12, top: 4, bottom: 4 } },
                    scales: {
                        xAxes: [{ ticks: { beginAtZero: true, stepSize: 1, fontSize: 9, fontColor: '#94a3b8', callback: v => Number.isInteger(v) ? v : '' }, gridLines: { color: 'rgba(0,0,0,.04)' } }],
                        yAxes: [{ ticks: { fontSize: 10, fontColor: '#374151', padding: 3 }, gridLines: { display: false } }]
                    },
                    tooltips: {
                        callbacks: { label: (item, d) => { const v = d.datasets[0].data[item.index]; const pct = data.total > 0 ? Math.round(v/data.total*100) : 0; return `  ${v} (${pct}%)`; } },
                        backgroundColor: 'rgba(13,27,42,.9)', titleFontSize: 10, bodyFontSize: 10, cornerRadius: 5,
                    },
                    animation: { duration: 350 }
                }
            });
        }
    },

    init() { this.render(); }
};

/* ════════════════════════════════════════════════════════════════
   axChart — Motor de gráfica inteligente con filtros
════════════════════════════════════════════════════════════════ */

// Datos crudos del servidor
const _tiData   = @json($tiByStatus ?? []);
const _otroData = @json($otroByStatus ?? []);
const _modData  = @json($assignmentsByModality ?? []);

// Colores por defecto — se pueden sobreescribir desde personalizar
const DEFAULT_COLORS = {
    'Disponible':'#16a34a','Asignado':'#1d4ed8','Mantenimiento':'#d97706',
    'En Garantía':'#0ea5e9','En Traslado':'#0891b2','En Bodega':'#64748b',
    'Baja':'#dc2626','Donado':'#374151','Vendido':'#111827','Préstamo':'#7c3aed'
};
const MOD_COLORS = {'remoto':'#1d4ed8','presencial':'#16a34a','hibrido':'#d97706'};
const MOD_LABELS = {'remoto':'Remoto','presencial':'Presencial','hibrido':'Mixto'};
const ASG_GROUPS = {
    'Disponible':  { g:'Disponible',   c:'#16a34a' },
    'Asignado':    { g:'Asignado',     c:'#1d4ed8' },
    'Préstamo':    { g:'En Préstamo',  c:'#7c3aed' },
    'Mantenimiento':{ g:'Mantenimiento',c:'#d97706' },
    'En Garantía': { g:'Mantenimiento',c:'#d97706' },
    'En Traslado': { g:'En Tránsito',  c:'#0891b2' },
    'En Bodega':   { g:'En Bodega',    c:'#64748b' },
    'Baja':        { g:'Dados de Baja',c:'#dc2626' },
    'Donado':      { g:'Dados de Baja',c:'#dc2626' },
    'Vendido':     { g:'Dados de Baja',c:'#dc2626' },
};

const axChart = {
    state: {
        domain:       'all',      // 'all' | 'ti' | 'otro'
        group:        'status',   // 'status' | 'assignment' | 'modality'
        type:         'doughnut', // 'doughnut' | 'bar'
        barStyle:     'normal',   // 'normal' | 'gradient'
        statusFilter: [],         // [] = todos; array = solo estos estados
    },
    colors: Object.assign({}, DEFAULT_COLORS),
    _donut: null,
    _bar:   null,

    init() {
        const saved = JSON.parse(localStorage.getItem('axvos_chart') || '{}');
        if (saved.domain)       this.state.domain       = saved.domain;
        if (saved.group)        this.state.group        = saved.group;
        if (saved.type)         this.state.type         = saved.type;
        if (saved.barStyle)     this.state.barStyle     = saved.barStyle;
        if (saved.statusFilter) this.state.statusFilter = saved.statusFilter;
        const savedColors = JSON.parse(localStorage.getItem('axvos_chart_colors') || '{}');
        Object.assign(this.colors, savedColors);
        this._syncFilterUI();
        this._renderStatusChips();
        this.render();
    },

    saveState() {
        localStorage.setItem('axvos_chart', JSON.stringify(this.state));
    },

    setDomain(btn) {
        document.querySelectorAll('#chartDomainTabs .ax-ft').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        this.state.domain = btn.dataset.domain;
        this.state.statusFilter = [];
        this.saveState();
        this._renderStatusChips();
        this.render();
    },

    setGroup(btn) {
        document.querySelectorAll('#chartGroupTabs .ax-ft').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        this.state.group = btn.dataset.group;
        this.state.statusFilter = [];
        this.saveState();
        this._renderStatusChips();
        this.render();
    },

    // Toggle a specific status in the filter
    setStatusFilter(status) {
        const idx = this.state.statusFilter.indexOf(status);
        if (idx >= 0) {
            this.state.statusFilter.splice(idx, 1);
        } else {
            this.state.statusFilter.push(status);
        }
        this.saveState();
        this._syncStatusChipUI();
        this.render();
    },

    clearStatusFilter() {
        this.state.statusFilter = [];
        this.saveState();
        this._syncStatusChipUI();
        this.render();
    },

    // Build raw counts for current domain (used by chips)
    _getRawCounts() {
        if (this.state.domain === 'ti')   return Object.assign({}, _tiData);
        if (this.state.domain === 'otro') return Object.assign({}, _otroData);
        const all = {};
        [...Object.keys(_tiData), ...Object.keys(_otroData)]
            .filter((v,i,a) => a.indexOf(v) === i)
            .forEach(s => { all[s] = (_tiData[s]||0) + (_otroData[s]||0); });
        return all;
    },

    // Render status chip pills (only visible when group=status)
    _renderStatusChips() {
        const row = document.getElementById('statusChipsRow');
        if (!row) return;
        const isStatus = this.state.group === 'status';
        row.style.display = isStatus ? '' : 'none';
        if (!isStatus) return;

        const raw = this._getRawCounts();
        const allStatuses = Object.keys(DEFAULT_COLORS);
        const chips = document.getElementById('statusChips');
        if (!chips) return;

        chips.innerHTML = allStatuses.map(status => {
            const count = raw[status] || 0;
            const color = this.colors[status] || '#6b7280';
            const isActive = this.state.statusFilter.length === 0 ||
                             this.state.statusFilter.includes(status);
            const style = isActive
                ? `background:${color};border-color:${color};color:#fff;`
                : `border-color:${color};color:${color};background:transparent;`;
            return `<button class="ax-status-chip ${isActive ? 'active' : ''}"
                        style="${style}"
                        onclick="axChart.setStatusFilter('${status}')">
                ${status}${count > 0 ? ' <span style="font-weight:400;opacity:.85">('+count+')</span>' : ''}
            </button>`;
        }).join('');

        this._syncStatusChipUI();
    },

    _syncStatusChipUI() {
        const clearBtn = document.getElementById('statusClearBtn');
        if (clearBtn) clearBtn.style.display = this.state.statusFilter.length > 0 ? '' : 'none';
        // Sync chip active states
        const chips = document.querySelectorAll('.ax-status-chip');
        chips.forEach(chip => {
            const status = chip.textContent.trim().replace(/\s*\(.*\)/, '');
            const color  = this.colors[status] || '#6b7280';
            const isActive = this.state.statusFilter.length === 0 ||
                             this.state.statusFilter.includes(status);
            chip.classList.toggle('active', isActive);
            if (isActive) {
                chip.style.cssText = `background:${color};border-color:${color};color:#fff;`;
            } else {
                chip.style.cssText = `border-color:${color};color:${color};background:transparent;`;
            }
        });
    },

    setType(type, btn) {
        document.querySelectorAll('.ax-chart-btn').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        this.state.type = type;
        this.saveState();
        this.render();
    },

    setBarStyle(style, btn) {
        document.querySelectorAll('#barStyleNormal,#barStyleGradient').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        this.state.barStyle = style;
        this.saveState();
        if (this.state.type === 'bar') this.render();
    },

    toggleFilters(btn) {
        const bar = document.getElementById('axChartFilters');
        if (!bar) return;
        const isOpen = bar.classList.toggle('ax-filter-open');
        if (btn) btn.classList.toggle('active', isOpen);
        this._updateFilterBadge();
    },

    _updateFilterBadge() {
        const btn = document.getElementById('btnFilter');
        if (!btn) return;
        const active = (this.state.domain !== 'all' ? 1 : 0)
                     + (this.state.group  !== 'status' ? 1 : 0)
                     + this.state.statusFilter.length;
        let badge = btn.querySelector('.ax-filter-badge');
        if (active > 0) {
            if (!badge) { badge = document.createElement('span'); badge.className = 'ax-filter-badge'; btn.appendChild(badge); }
            badge.textContent = active;
        } else if (badge) {
            badge.remove();
        }
    },

    setStatusColor(status, hex) {
        this.colors[status] = hex;
        const saved = JSON.parse(localStorage.getItem('axvos_chart_colors') || '{}');
        saved[status] = hex;
        localStorage.setItem('axvos_chart_colors', JSON.stringify(saved));
        // Update dot in drawer
        const slug = status.toLowerCase().replace(/\s+/g,'-').replace(/[^a-z0-9-]/g,'');
        const dot = document.getElementById('sdot_' + slug);
        if (dot) dot.style.background = hex;
        this.render();
    },

    resetColors() {
        this.colors = Object.assign({}, DEFAULT_COLORS);
        localStorage.removeItem('axvos_chart_colors');
        // Reset color inputs
        document.querySelectorAll('.ax-status-color-input').forEach(inp => {
            const def = DEFAULT_COLORS[inp.dataset.status];
            if (def) {
                inp.value = def;
                const slug = inp.dataset.status.toLowerCase().replace(/\s+/g,'-').replace(/[^a-z0-9-]/g,'');
                const dot = document.getElementById('sdot_' + slug);
                if (dot) dot.style.background = def;
            }
        });
        this.render();
    },

    // Construye dataset según filtros
    getData() {
        const { domain, group } = this.state;

        if (group === 'modality') {
            const keys = Object.keys(_modData);
            return {
                labels: keys.map(k => MOD_LABELS[k] || k),
                values: Object.values(_modData),
                colors: keys.map(k => MOD_COLORS[k] || '#6b7280'),
                total:  Object.values(_modData).reduce((a,b) => a+b, 0),
                sublabel: 'asign.',
            };
        }

        // Seleccionar fuente de datos
        let raw = {};
        if (domain === 'ti') {
            raw = Object.assign({}, _tiData);
        } else if (domain === 'otro') {
            raw = Object.assign({}, _otroData);
        } else {
            // Combinar TI + OTRO
            const all = {};
            [...Object.keys(_tiData), ...Object.keys(_otroData)]
                .filter((v,i,a) => a.indexOf(v) === i)
                .forEach(s => { all[s] = (_tiData[s]||0) + (_otroData[s]||0); });
            raw = all;
        }

        if (group === 'assignment') {
            // Agrupar por categoría de asignación
            const grouped = {};
            Object.entries(raw).forEach(([status, count]) => {
                const def = ASG_GROUPS[status];
                if (def) {
                    grouped[def.g] = (grouped[def.g] || 0) + count;
                } else {
                    grouped[status] = (grouped[status] || 0) + count;
                }
            });
            // Colors for groups
            const gcols = {
                'Disponible':'#16a34a','Asignado':'#1d4ed8','En Préstamo':'#7c3aed',
                'Mantenimiento':'#d97706','En Tránsito':'#0891b2','En Bodega':'#64748b',
                'Dados de Baja':'#dc2626'
            };
            const labels = Object.keys(grouped);
            return {
                labels,
                values: Object.values(grouped),
                colors: labels.map(l => gcols[l] || '#6b7280'),
                total:  Object.values(grouped).reduce((a,b) => a+b, 0),
                sublabel: 'activos',
            };
        }

        // Por estado (default) — respeta statusFilter
        if (this.state.statusFilter.length > 0) {
            const filtered = {};
            this.state.statusFilter.forEach(s => {
                if (raw[s] !== undefined) filtered[s] = raw[s];
            });
            raw = filtered;
        }
        const labels = Object.keys(raw);
        return {
            labels,
            values: Object.values(raw),
            colors: labels.map(l => this.colors[l] || DEFAULT_COLORS[l] || '#6b7280'),
            total:  Object.values(raw).reduce((a,b) => a+b, 0),
            sublabel: this.state.statusFilter.length === 1 ? labels[0] : 'activos',
        };
    },

    render() {
        if (typeof Chart === 'undefined') return;
        const data    = this.getData();
        const hasData = data.total > 0;

        document.getElementById('chartNoData').style.display = hasData ? 'none' : '';
        this._updateFilterBadge();

        if (this.state.type === 'doughnut') {
            document.getElementById('chartAreaDonut').style.display = '';
            document.getElementById('chartAreaBar').style.display   = 'none';
            if (!hasData) return;
            this._renderDonut(data);
        } else {
            document.getElementById('chartAreaDonut').style.display = 'none';
            const barArea = document.getElementById('chartAreaBar');
            barArea.style.display = '';
            // Dynamic height: ~28px per label
            const h = Math.max(120, data.labels.length * 28 + 20);
            barArea.style.height = h + 'px';
            if (!hasData) return;
            this._renderBar(data);
        }

        this._renderLegend(data);
        document.getElementById('donutCenterVal').textContent = data.total;
        document.getElementById('donutCenterLbl').textContent = data.sublabel;
    },

    _renderDonut(data) {
        if (this._donut) { this._donut.destroy(); this._donut = null; }
        const ctx = document.getElementById('mainChart');
        if (!ctx) return;

        const isAll  = this.state.domain === 'all' && this.state.group === 'status';
        const sf     = this.state.statusFilter;

        // Build labels = union of both datasets filtered
        let labels, tiVals, otroVals, colors;
        if (isAll) {
            const allKeys = Object.keys(DEFAULT_COLORS);
            labels   = sf.length > 0
                ? allKeys.filter(k => sf.includes(k) && ((_tiData[k]||0)+(_otroData[k]||0)) > 0)
                : allKeys.filter(k => ((_tiData[k]||0)+(_otroData[k]||0)) > 0);
            tiVals   = labels.map(l => _tiData[l]   || 0);
            otroVals = labels.map(l => _otroData[l] || 0);
            colors   = labels.map(l => this.colors[l] || DEFAULT_COLORS[l] || '#6b7280');
        }

        const datasets = isAll ? [
            // Outer ring: TI
            { label: 'TI', data: tiVals,   backgroundColor: colors, borderWidth: 2, borderColor: '#fff', hoverBorderWidth: 2 },
            // Inner ring: Otros
            { label: 'Otros', data: otroVals, backgroundColor: colors.map(c => c + '99'),
              borderWidth: 2, borderColor: '#fff', hoverBorderWidth: 2 },
        ] : [
            { data: data.values, backgroundColor: data.colors, borderWidth: 2, borderColor: '#fff', hoverBorderWidth: 2 }
        ];

        const chartLabels = isAll ? labels : data.labels;
        const totalForTooltip = isAll
            ? labels.reduce((s,l) => s + (_tiData[l]||0) + (_otroData[l]||0), 0)
            : data.total;

        this._donut = new Chart(ctx, {
            type: 'doughnut',
            data: { labels: chartLabels, datasets },
            options: {
                cutoutPercentage: 65,
                legend: { display: false },
                tooltips: {
                    callbacks: {
                        title: (items, d) => d.labels[items[0].index],
                        label: (item, d) => {
                            const val = d.datasets[item.datasetIndex].data[item.index];
                            const lbl = item.datasetIndex === 0 ? 'TI' : 'Otros';
                            const pct = totalForTooltip > 0 ? Math.round(val / totalForTooltip * 100) : 0;
                            return isAll
                                ? ` ${lbl}: ${val} (${pct}%)`
                                : ` ${d.labels[item.index]}: ${val} (${pct}%)`;
                        }
                    },
                    backgroundColor: 'rgba(13,27,42,.9)',
                    titleFontSize: 11,
                    bodyFontSize: 10,
                    cornerRadius: 6,
                    xPadding: 10,
                    yPadding: 7,
                },
                animation: { animateScale: true, duration: 450 }
            }
        });

        // Update center for multi-ring
        if (isAll) {
            const total = tiVals.reduce((a,b)=>a+b,0) + otroVals.reduce((a,b)=>a+b,0);
            document.getElementById('donutCenterVal').textContent = total;
            document.getElementById('donutCenterLbl').textContent = 'activos';
        }
    },

    _renderBar(data) {
        if (this._bar) { this._bar.destroy(); this._bar = null; }
        const ctx = document.getElementById('mainBarChart');
        if (!ctx) return;

        const bgColors = data.colors.map(c => c + (this.state.barStyle === 'gradient' ? 'bb' : 'dd'));

        this._bar = new Chart(ctx, {
            type: 'horizontalBar',
            data: {
                labels: data.labels,
                datasets: [{
                    data: data.values,
                    backgroundColor: bgColors,
                    borderColor: data.colors,
                    borderWidth: 1.5,
                    borderSkipped: 'left',
                    barThickness: 16,
                }]
            },
            options: {
                maintainAspectRatio: false,
                legend: { display: false },
                layout: { padding: { left: 4, right: 8, top: 4, bottom: 4 } },
                scales: {
                    xAxes: [{
                        ticks: {
                            beginAtZero: true,
                            stepSize: 1,
                            fontSize: 9,
                            fontColor: '#94a3b8',
                            callback: val => Number.isInteger(val) ? val : ''
                        },
                        gridLines: { color: 'rgba(0,0,0,.04)', zeroLineColor: 'rgba(0,0,0,.08)' }
                    }],
                    yAxes: [{
                        ticks: { fontSize: 10, fontColor: '#374151', padding: 3 },
                        gridLines: { display: false }
                    }]
                },
                tooltips: {
                    callbacks: {
                        label: (item, d) => {
                            const val = d.datasets[0].data[item.index];
                            const pct = data.total > 0 ? Math.round(val/data.total*100) : 0;
                            return `  ${val} (${pct}%)`;
                        }
                    },
                    backgroundColor: 'rgba(13,27,42,.9)',
                    titleFontSize: 10,
                    bodyFontSize: 10,
                    cornerRadius: 5,
                    xPadding: 8,
                    yPadding: 6,
                },
                animation: { duration: 350 }
            }
        });
    },

    _renderLegend(data) {
        const el = document.getElementById('mainLegend');
        if (!el) return;
        const total = data.total;
        el.innerHTML = data.labels.map((l, i) => {
            const v = data.values[i];
            const pct = total > 0 ? Math.round(v/total*100) : 0;
            const color = data.colors[i];
            return `<span class="ax-legend-item-x" title="${l}: ${v} activos (${pct}%)"
                         onclick="axChart.setStatusFilter('${l}')"
                         style="cursor:pointer;">
                <span class="ax-legend-dot-x" style="background:${color};"></span>
                <span class="ax-legend-name">${l}</span>
                <span class="ax-legend-count">${v}</span>
                <span class="ax-legend-pct">${pct}%</span>
            </span>`;
        }).join('');
    },

    _syncFilterUI() {
        // Domain tabs
        document.querySelectorAll('#chartDomainTabs .ax-ft').forEach(b => {
            b.classList.toggle('active', b.dataset.domain === this.state.domain);
        });
        // Group tabs
        document.querySelectorAll('#chartGroupTabs .ax-ft').forEach(b => {
            b.classList.toggle('active', b.dataset.group === this.state.group);
        });
        // Type buttons
        document.getElementById('btnDonut').classList.toggle('active', this.state.type === 'doughnut');
        document.getElementById('btnBar').classList.toggle('active',   this.state.type === 'bar');
        // Bar style
        const bsn = document.getElementById('barStyleNormal');
        const bsg = document.getElementById('barStyleGradient');
        if (bsn) bsn.classList.toggle('active', this.state.barStyle === 'normal');
        if (bsg) bsg.classList.toggle('active', this.state.barStyle === 'gradient');
        // Restore color inputs
        const savedColors = JSON.parse(localStorage.getItem('axvos_chart_colors') || '{}');
        document.querySelectorAll('.ax-status-color-input').forEach(inp => {
            const c = savedColors[inp.dataset.status] || DEFAULT_COLORS[inp.dataset.status];
            if (c) {
                inp.value = c;
                const slug = inp.dataset.status.toLowerCase().replace(/\s+/g,'-').replace(/[^a-z0-9-]/g,'');
                const dot = document.getElementById('sdot_' + slug);
                if (dot) dot.style.background = c;
            }
        });
        // Restore clear button state
        const clearBtn = document.getElementById('statusClearBtn');
        if (clearBtn) clearBtn.style.display = this.state.statusFilter.length > 0 ? '' : 'none';
    }
};

// Inicializar gráficas
axChart.init();
axTypesChart.init();

/* ════════════════════════════════════════════════════════════════
   axDrawer — Panel de personalización
════════════════════════════════════════════════════════════════ */
const axDrawer = {
    _tabs: ['appearance','views','charts','modules','widgets'],

    open() {
        document.getElementById('axDrawerPanel').classList.add('open');
        document.getElementById('axDrawerOverlay').classList.add('open');
        this.syncSwatches();
        this.syncMode();
        this.syncModuleMode();
        this.syncModuleColors();
    },
    close() {
        document.getElementById('axDrawerPanel').classList.remove('open');
        document.getElementById('axDrawerOverlay').classList.remove('open');
    },
    tab(el) {
        document.querySelectorAll('.ax-drawer-tab').forEach(t => t.classList.remove('active'));
        el.classList.add('active');
        const tabId = el.dataset.tab;
        this._tabs.forEach(t => {
            const el = document.getElementById('tab' + t.charAt(0).toUpperCase() + t.slice(1));
            if (el) el.style.display = (t === tabId) ? '' : 'none';
        });
    },
    setColor(hex) {
        window.axApplyTheme({ primary: hex });
        this.syncSwatches();
        const cp = document.getElementById('axColorCustom');
        if (cp) cp.value = hex;
    },
    setMode(mode) {
        window.axApplyTheme({ dark: mode === 'dark' });
        this.syncMode();
    },
    syncSwatches() {
        const stored = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
        const cur = (stored.primary || '#00b4d8').toLowerCase();
        document.querySelectorAll('.ax-swatch').forEach(s => {
            s.classList.toggle('active', s.dataset.color.toLowerCase() === cur);
        });
        const cp = document.getElementById('axColorCustom');
        if (cp) cp.value = stored.primary || '#00b4d8';
    },
    syncMode() {
        const dark = document.documentElement.hasAttribute('data-theme');
        const lb = document.getElementById('modeLightBtn');
        const db = document.getElementById('modeDarkBtn');
        if (lb) lb.classList.toggle('active', !dark);
        if (db) db.classList.toggle('active',  dark);
    },
    applyPreset(name) {
        const presets = {
            'cyan-light':  { primary: '#00b4d8', dark: false },
            'navy-dark':   { primary: '#1d4ed8', dark: true  },
            'violet-dark': { primary: '#7c3aed', dark: true  },
            'green-light': { primary: '#059669', dark: false },
        };
        const p = presets[name];
        if (p) { this.setColor(p.primary); this.setMode(p.dark ? 'dark' : 'light'); }
    },
    toggleWidget(id, show) {
        const key = 'widget' + id.charAt(0).toUpperCase() + id.slice(1);
        const el = document.getElementById(key);
        if (el) el.style.display = show ? '' : 'none';
        const stored = JSON.parse(localStorage.getItem('axvos_widgets') || '{}');
        stored[id] = show;
        localStorage.setItem('axvos_widgets', JSON.stringify(stored));
    },
    toggleKpi(id, show) {
        const el = document.getElementById(id);
        if (el) el.style.display = show ? '' : 'none';
        const stored = JSON.parse(localStorage.getItem('axvos_kpis') || '{}');
        stored[id] = show;
        localStorage.setItem('axvos_kpis', JSON.stringify(stored));
    },
    // Módulos
    setModuleMode(mode) {
        document.getElementById('modUnifiedBtn').classList.toggle('active', mode === 'unified');
        document.getElementById('modCustomBtn').classList.toggle('active',  mode === 'custom');
        document.getElementById('modCustomSection').style.display = mode === 'custom' ? '' : 'none';
        const stored = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
        stored.mode = mode;
        localStorage.setItem('axvos_modules', JSON.stringify(stored));
    },
    setModuleColor(moduleKey, hex) {
        const stored = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
        if (!stored.colors) stored.colors = {};
        stored.colors[moduleKey] = hex;
        localStorage.setItem('axvos_modules', JSON.stringify(stored));
    },
    resetModuleColors() {
        const stored = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
        stored.colors = {};
        localStorage.setItem('axvos_modules', JSON.stringify(stored));
        document.querySelectorAll('.ax-module-color-input').forEach(inp => { inp.value = '#00b4d8'; });
    },
    syncModuleMode() {
        const stored = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
        const mode = stored.mode || 'unified';
        const ub = document.getElementById('modUnifiedBtn');
        const cb = document.getElementById('modCustomBtn');
        const cs = document.getElementById('modCustomSection');
        if (ub) ub.classList.toggle('active', mode === 'unified');
        if (cb) cb.classList.toggle('active',  mode === 'custom');
        if (cs) cs.style.display = mode === 'custom' ? '' : 'none';
    },
    syncModuleColors() {
        const stored = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
        const colors = stored.colors || {};
        document.querySelectorAll('.ax-module-color-input').forEach(inp => {
            const c = colors[inp.dataset.module];
            if (c) inp.value = c;
        });
    }
};

// Eventos globales del drawer
document.querySelectorAll('.ax-swatch').forEach(s => {
    s.addEventListener('click', () => axDrawer.setColor(s.dataset.color));
});
const axcp = document.getElementById('axColorCustom');
if (axcp) axcp.addEventListener('input', function() { axDrawer.setColor(this.value); });

// Restaurar preferencias al cargar
(function() {
    // Widgets
    const wst = JSON.parse(localStorage.getItem('axvos_widgets') || '{}');
    Object.entries(wst).forEach(([id, show]) => {
        const el = document.getElementById('widget' + id.charAt(0).toUpperCase() + id.slice(1));
        if (el) el.style.display = show ? '' : 'none';
        const sw = document.querySelector(`input[data-widget="${id}"]`);
        if (sw) sw.checked = show;
    });
    // KPIs
    const kst = JSON.parse(localStorage.getItem('axvos_kpis') || '{}');
    Object.entries(kst).forEach(([id, show]) => {
        const el = document.getElementById(id);
        if (el) el.style.display = show ? '' : 'none';
        const sw = document.querySelector(`input[data-kpi="${id}"]`);
        if (sw) sw.checked = show;
    });
})();

// Inicializar filtros globales y vistas
axDash.init();
</script>
@stop
