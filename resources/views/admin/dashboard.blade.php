@extends('adminlte::page')

@section('title', 'Dashboard')

@section('css')
@include('partials._corp-styles')
<style>
/* ── Dashboard header ───────────────────────────────────────── */
.dash-greeting { font-size: 1.15rem; font-weight: 800; color: var(--corp-text); }
.dash-date     { font-size: .78rem; color: var(--corp-muted); }
.dash-badge    {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 11px; border-radius: 20px;
    background: rgba(22,163,74,.08); border: 1px solid rgba(22,163,74,.2);
    font-size: .7rem; font-weight: 600; color: #16a34a;
}
.dash-pulse {
    width: 6px; height: 6px; border-radius: 50%; background: #16a34a;
    display: inline-block; animation: dsPulse 2s ease infinite;
}
@keyframes dsPulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(.7)} }

/* ── Domain tabs ────────────────────────────────────────────── */
.ds-tabs { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; margin-bottom: 1rem; }
.ds-tab {
    display: inline-flex; align-items: center; gap: 5px;
    padding: .32rem .85rem; border-radius: 20px;
    font-size: .78rem; font-weight: 600;
    border: 1.5px solid var(--corp-border);
    background: var(--corp-surface); color: var(--corp-muted);
    cursor: pointer; transition: all .15s;
}
.ds-tab i { font-size: .68rem; }
.ds-tab:hover { border-color: var(--corp-primary); color: var(--corp-primary); }
.ds-tab.active { background: var(--corp-primary); border-color: var(--corp-primary); color: #fff; }

/* ── KPI row ────────────────────────────────────────────────── */
.ds-kpi-row { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 1rem; }
.ds-kpi {
    display: flex; align-items: center; gap: 11px;
    padding: 11px 15px;
    background: var(--corp-surface);
    border: 1px solid var(--corp-border);
    border-radius: var(--corp-radius);
    box-shadow: var(--corp-shadow);
    min-width: 120px; flex: 1;
    text-decoration: none !important;
    color: var(--corp-text) !important;
    transition: transform .15s, box-shadow .15s;
}
a.ds-kpi:hover { transform: translateY(-2px); box-shadow: var(--corp-shadow-md); }
.ds-kpi-alert { border-color: #fca5a5; background: #fff5f5; }
.ds-kpi-warn  { border-color: #fde68a; background: #fffbeb; }
.ds-kpi-icon {
    width: 38px; height: 38px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1rem; flex-shrink: 0;
}
.ds-kpi-val { font-size: 1.4rem; font-weight: 800; line-height: 1; color: var(--corp-text); }
.ds-kpi-lbl { font-size: .62rem; color: var(--corp-muted); text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; }

/* ── Chart card ─────────────────────────────────────────────── */
.ds-chart-tabs { display: flex; align-items: center; gap: 3px; }
.ds-ct-btn {
    width: 26px; height: 26px;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: 6px; font-size: .7rem;
    border: 1.5px solid var(--corp-border);
    background: var(--corp-surface); color: var(--corp-muted);
    cursor: pointer; transition: all .13s;
}
.ds-ct-btn.active { background: var(--corp-primary); border-color: var(--corp-primary); color: #fff; }
.ds-ct-btn:hover:not(.active) { border-color: var(--corp-primary); color: var(--corp-primary); }
.ds-filter-tabs { display: flex; gap: 3px; }
.ds-ft {
    padding: 3px 10px; border-radius: 15px; font-size: .7rem; font-weight: 600;
    border: 1.5px solid var(--corp-border);
    background: var(--corp-surface); color: var(--corp-muted);
    cursor: pointer; transition: all .13s;
}
.ds-ft.active { background: var(--corp-primary); border-color: var(--corp-primary); color: #fff; }
.ds-ft:hover:not(.active) { border-color: var(--corp-primary); color: var(--corp-primary); }

.ds-donut-wrap { display: flex; align-items: center; justify-content: center; padding: .75rem; }
.ds-donut-inner {
    position: relative; width: 180px; height: 180px; flex-shrink: 0;
}
.ds-donut-center {
    position: absolute; inset: 0;
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    pointer-events: none;
}
.ds-donut-val { font-size: 1.65rem; font-weight: 900; color: var(--corp-text); line-height: 1; }
.ds-donut-lbl { font-size: .58rem; color: var(--corp-muted); text-transform: uppercase; letter-spacing: .04em; }
.ds-legend { padding: .35rem 1.25rem .6rem; display: flex; flex-wrap: wrap; gap: 5px; }
.ds-leg-item {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 3px 9px; border-radius: 12px;
    background: var(--corp-bg); border: 1px solid var(--corp-border);
    font-size: .71rem; font-weight: 600; color: var(--corp-text-2);
    cursor: pointer; transition: all .12s;
}
.ds-leg-item:hover { border-color: var(--corp-border-dark); }
.ds-leg-item.ds-leg-faded { opacity: .35; }
.ds-leg-dot { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; }
.ds-chart-nodata {
    display: flex; flex-direction: column; align-items: center;
    justify-content: center; padding: 2rem; color: var(--corp-muted-light);
    gap: .5rem;
}
.ds-chart-nodata i { font-size: 1.8rem; opacity: .25; }
.ds-chart-nodata span { font-size: .78rem; }

/* ── Alerts widget ──────────────────────────────────────────── */
.ds-alert-item {
    display: flex; align-items: center; gap: 10px;
    padding: .65rem 1.25rem; border-bottom: 1px solid var(--corp-border);
    transition: background .12s;
}
.ds-alert-item:last-child { border-bottom: none; }
.ds-alert-item:hover { background: var(--corp-bg); }
.ds-alert-icon {
    width: 30px; height: 30px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: .75rem; flex-shrink: 0;
}
.ds-ai-danger { background: rgba(220,38,38,.1);   color: #dc2626; }
.ds-ai-warn   { background: rgba(217,119,6,.1);   color: #d97706; }
.ds-ai-info   { background: rgba(8,145,178,.1);   color: #0891b2; }
.ds-ai-muted  { background: rgba(100,116,139,.1); color: #64748b; }
.ds-alert-title { font-size: .78rem; font-weight: 700; color: var(--corp-text); line-height: 1.2; }
.ds-alert-sub   { font-size: .65rem; color: var(--corp-muted-light); }
.ds-alert-val   { font-size: 1.25rem; font-weight: 800; color: var(--corp-text); min-width: 28px; text-align: right; }
.ds-alert-val-danger { color: #dc2626; }
.ds-alert-val-warn   { color: #d97706; }
.ds-alert-empty {
    display: flex; align-items: center; justify-content: center;
    gap: 8px; padding: 2rem; color: #16a34a; font-size: .82rem;
}
.ds-alerts-footer {
    display: flex; align-items: center; justify-content: space-around;
    padding: .6rem 1rem;
    border-top: 1px solid var(--corp-border);
    background: var(--corp-bg);
}
.ds-af-stat { display: flex; flex-direction: column; align-items: center; gap: 1px; }
.ds-af-val  { font-size: 1rem; font-weight: 800; color: var(--corp-text); line-height: 1; }
.ds-af-lbl  { font-size: .57rem; color: var(--corp-muted-light); text-transform: uppercase; letter-spacing: .04em; }
.ds-af-sep  { width: 1px; height: 24px; background: var(--corp-border); }

/* ── Upcoming loans ─────────────────────────────────────────── */
.ds-loan-card {
    background: var(--corp-surface);
    border: 1px solid var(--corp-border);
    border-left: 3px solid var(--corp-border);
    border-radius: var(--corp-radius-sm);
    padding: .7rem .85rem;
}
.ds-loan-badge {
    display: inline-flex; align-items: center;
    padding: 2px 7px; border-radius: 10px;
    font-size: .66rem; font-weight: 700;
    border: 1px solid; background: rgba(255,255,255,.6);
}

/* ── Timeline ───────────────────────────────────────────────── */
.ds-timeline { padding: .75rem 1.25rem; display: flex; flex-direction: column; }
.ds-tl-item  { display: flex; align-items: flex-start; gap: 10px; padding-bottom: .85rem; position: relative; }
.ds-tl-item:last-child { padding-bottom: 0; }
.ds-tl-dot {
    width: 26px; height: 26px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: .6rem; flex-shrink: 0; margin-top: 1px;
    border: 2px solid var(--corp-surface);
}
.ds-tl-assign { background: rgba(22,163,74,.12); color: #16a34a; }
.ds-tl-return { background: rgba(100,116,139,.12); color: #64748b; }
.ds-tl-line {
    position: absolute; left: 12px; top: 28px; bottom: 0;
    width: 1px; background: var(--corp-border);
}
.ds-tl-item:last-child .ds-tl-line { display: none; }
.ds-tl-body   { flex: 1; padding-top: 2px; }
.ds-tl-action { display: flex; align-items: center; gap: 6px; margin-bottom: 2px; }
.ds-tl-tag {
    font-size: .65rem; font-weight: 700; padding: 1px 7px; border-radius: 9px; border: 1px solid;
}
.ds-tl-tag-assign { background: #ecfdf5; color: #065f46; border-color: #a7f3d0; }
.ds-tl-tag-return { background: #f1f5f9; color: #475569; border-color: #cbd5e1; }
.ds-tl-code   { font-family: monospace; font-size: .78rem; font-weight: 700; color: var(--corp-primary); }
.ds-tl-who    { font-size: .74rem; color: var(--corp-text-2); }
.ds-tl-who-link { color: var(--corp-primary); text-decoration: none; }
.ds-tl-who-link:hover { text-decoration: underline; }
.ds-tl-time   { font-size: .65rem; color: var(--corp-muted-light); margin-top: 1px; display: block; }

/* ── Loading bar ────────────────────────────────────────────── */
.ds-loading-bar {
    position: fixed; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, var(--corp-primary) 0%, rgba(15,76,129,.3) 100%);
    z-index: 9999; opacity: 0; pointer-events: none;
}
.ds-loading-bar.ds-loading { animation: dsLoad 1.1s ease infinite; opacity: 1; }
@keyframes dsLoad { 0%{transform:scaleX(.05)} 60%{transform:scaleX(.75)} 100%{transform:scaleX(1);opacity:0} }

/* ── Quick actions ──────────────────────────────────────────── */
.ds-actions { display: flex; flex-wrap: wrap; gap: 6px; }

@media (max-width: 576px) {
    .ds-kpi { min-width: calc(50% - 5px); }
    .ds-donut-wrap { flex-direction: column; }
}

/* ── Branch select ──────────────────────────────────────── */
.ds-branch-sel {
    appearance: none; -webkit-appearance: none;
    padding: 3px 24px 3px 10px; border-radius: 20px;
    font-size: .76rem; font-weight: 600;
    border: 1.5px solid var(--corp-border);
    background: var(--corp-surface) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='8' height='5'%3E%3Cpath d='M0 0l4 5 4-5z' fill='%2394a3b8'/%3E%3C/svg%3E") no-repeat right 8px center;
    color: var(--corp-text-2); cursor: pointer; outline: none;
    transition: border-color .13s, color .13s;
    max-width: 175px;
}
.ds-branch-sel:hover, .ds-branch-sel:focus { border-color: var(--corp-primary); color: var(--corp-primary); }
.ds-branch-sel.ds-active { border-color: var(--corp-primary); color: var(--corp-primary); background-color: rgba(var(--corp-primary-rgb, 0,180,216),.06); }
</style>
@stop

@section('content_header')
<div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:10px;">
    <div>
        <div class="dash-greeting">Hola, {{ explode(' ', auth()->user()->name)[0] }}</div>
        <div class="dash-date">{{ now()->locale('es')->isoFormat('dddd, D [de] MMMM YYYY') }} &nbsp;·&nbsp; AXVOS Inventory</div>
    </div>
    <span class="dash-badge"><span class="dash-pulse"></span> Sistema activo</span>
</div>
@stop

@section('content')

@php
    $seeTI     = auth()->user()->canAny(['tech.assets.view', 'tech.assets.index']);
    $seeOtro   = auth()->user()->canAny(['assets.view', 'assets.index']);
    $isAuditor = auth()->user()->hasRole('Auditor');
    $isAdmin   = auth()->user()->hasRole('Admin');
    $alertTotal = $overdueLoans + $dueSoonLoans + $actasPending + $inMaintenance;
@endphp

<div class="ds-loading-bar" id="dsLoadBar"></div>

{{-- ══════════════════════════════════════════════
     TABS DE DOMINIO — filtro por rol / módulo
══════════════════════════════════════════════ --}}
<div class="ds-tabs">
    <button class="ds-tab active" data-domain="all" onclick="dsDomain(this,'all')">
        <i class="fas fa-th-large"></i> General
    </button>
    @if($seeTI)
    <button class="ds-tab" data-domain="ti" onclick="dsDomain(this,'ti')">
        <i class="fas fa-laptop"></i> Tecnología
    </button>
    @endif
    @if($seeOtro)
    <button class="ds-tab" data-domain="otro" onclick="dsDomain(this,'otro')">
        <i class="fas fa-boxes"></i> Otros Activos
    </button>
    @endif
    @if($isAuditor || $isAdmin)
    <button class="ds-tab" data-domain="auditoria" onclick="dsDomain(this,'auditoria')">
        <i class="fas fa-search"></i> Auditoría
    </button>
    @endif

    {{-- Selector de sucursal --}}
    @if($branches->isNotEmpty())
    <div style="margin-left:auto;">
        <select id="dsBranchSel" class="ds-branch-sel" onchange="dsChangeBranch(this.value)" title="Filtrar por sucursal">
            <option value="">Todas las sucursales</option>
            @foreach($branches as $b)
            <option value="{{ $b->id }}">{{ $b->name }}</option>
            @endforeach
        </select>
    </div>
    @endif
</div>

{{-- ══════════════════════════════════════════════
     KPI STRIP
══════════════════════════════════════════════ --}}
<div class="ds-kpi-row">

    <div class="ds-kpi" id="kpi-total" data-domain="all">
        <div class="ds-kpi-icon" style="background:rgba(0,180,216,.1);color:#00b4d8;">
            <i class="fas fa-boxes"></i>
        </div>
        <div>
            <div class="ds-kpi-val">{{ $totalAssets }}</div>
            <div class="ds-kpi-lbl">Total Activos</div>
        </div>
    </div>

    @if($seeTI)
    <a href="{{ route('tech.assets.index') }}" class="ds-kpi" id="kpi-ti" data-domain="ti">
        <div class="ds-kpi-icon" style="background:rgba(29,78,216,.1);color:#1d4ed8;">
            <i class="fas fa-laptop"></i>
        </div>
        <div>
            <div class="ds-kpi-val">{{ $tiAssets }}</div>
            <div class="ds-kpi-lbl">Activos TI</div>
        </div>
    </a>

    <a href="{{ route('tech.assignments.index') }}" class="ds-kpi" id="kpi-asgn" data-domain="ti">
        <div class="ds-kpi-icon" style="background:rgba(22,163,74,.1);color:#16a34a;">
            <i class="fas fa-user-check"></i>
        </div>
        <div>
            <div class="ds-kpi-val">{{ $activeAssignments }}</div>
            <div class="ds-kpi-lbl">Asignaciones TI</div>
        </div>
    </a>
    @endif

    @if($seeOtro)
    <a href="{{ route('assets.index') }}" class="ds-kpi" id="kpi-otro" data-domain="otro">
        <div class="ds-kpi-icon" style="background:rgba(217,119,6,.1);color:#d97706;">
            <i class="fas fa-chair"></i>
        </div>
        <div>
            <div class="ds-kpi-val">{{ $otroAssets }}</div>
            <div class="ds-kpi-lbl">Otros Activos</div>
        </div>
    </a>

    <div class="ds-kpi" id="kpi-asgno" data-domain="otro">
        <div class="ds-kpi-icon" style="background:rgba(124,58,237,.1);color:#7c3aed;">
            <i class="fas fa-clipboard-list"></i>
        </div>
        <div>
            <div class="ds-kpi-val">{{ $otroActiveAssignments }}</div>
            <div class="ds-kpi-lbl">Asign. Otros</div>
        </div>
    </div>
    @endif

    @can('tech.loans.view')
    <div class="ds-kpi" id="kpi-loans" data-domain="ti">
        <div class="ds-kpi-icon" style="background:rgba(8,145,178,.1);color:#0891b2;">
            <i class="fas fa-exchange-alt"></i>
        </div>
        <div>
            <div class="ds-kpi-val">{{ $activeLoans }}</div>
            <div class="ds-kpi-lbl">Préstamos</div>
        </div>
    </div>
    @endcan

    @if($overdueLoans > 0)
    <div class="ds-kpi ds-kpi-alert" id="kpi-overdue" data-domain="ti">
        <div class="ds-kpi-icon" style="background:rgba(220,38,38,.1);color:#dc2626;">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div>
            <div class="ds-kpi-val" style="color:#dc2626;">{{ $overdueLoans }}</div>
            <div class="ds-kpi-lbl">Vencidos</div>
        </div>
    </div>
    @elseif($dueSoonLoans > 0)
    <div class="ds-kpi ds-kpi-warn" id="kpi-soon" data-domain="ti">
        <div class="ds-kpi-icon" style="background:rgba(217,119,6,.1);color:#d97706;">
            <i class="fas fa-clock"></i>
        </div>
        <div>
            <div class="ds-kpi-val" style="color:#d97706;">{{ $dueSoonLoans }}</div>
            <div class="ds-kpi-lbl">Por vencer</div>
        </div>
    </div>
    @endif

    @can('collaborators.index')
    <a href="{{ route('collaborators.index') }}" class="ds-kpi" id="kpi-collab" data-domain="all">
        <div class="ds-kpi-icon" style="background:rgba(55,65,81,.1);color:#374151;">
            <i class="fas fa-users"></i>
        </div>
        <div>
            <div class="ds-kpi-val">{{ $totalCollaborators }}</div>
            <div class="ds-kpi-lbl">Colaboradores</div>
        </div>
    </a>
    @endcan

</div>

{{-- ══════════════════════════════════════════════
     FILA: GRÁFICA + ALERTAS
══════════════════════════════════════════════ --}}
<div class="row mb-3">

    {{-- Gráfica distribución --}}
    @if($seeTI || $seeOtro)
    <div class="col-lg-7 mb-3 mb-lg-0">
        <div class="corp-card">
            <div class="corp-card-header">
                <span class="corp-card-title">
                    <i class="fas fa-chart-pie"></i> Distribución del Inventario
                </span>
                <div class="d-flex align-items-center" style="gap:8px;">
                    {{-- Dominio --}}
                    <div class="ds-filter-tabs" id="chartDomainTabs">
                        <button class="ds-ft active" data-domain="all"  onclick="axChart.setDomain(this)">Todo</button>
                        @if($seeTI)
                        <button class="ds-ft" data-domain="ti"   onclick="axChart.setDomain(this)">TI</button>
                        @endif
                        @if($seeOtro)
                        <button class="ds-ft" data-domain="otro" onclick="axChart.setDomain(this)">Otros</button>
                        @endif
                        <button class="ds-ft" data-domain="branch" onclick="axChart.setDomain(this)" title="Comparar sucursales">
                            <i class="fas fa-map-marker-alt" style="font-size:.65rem;"></i> Sucursales
                        </button>
                    </div>
                    <div style="width:1px;height:20px;background:var(--corp-border);"></div>
                    {{-- Tipo de gráfica --}}
                    <div class="ds-chart-tabs">
                        <button class="ds-ct-btn active" id="btnDonut" title="Anillos" onclick="axChart.setType('doughnut',this)"><i class="fas fa-circle-notch"></i></button>
                        <button class="ds-ct-btn"        id="btnBar"   title="Barras"  onclick="axChart.setType('bar',this)"><i class="fas fa-bars"></i></button>
                    </div>
                </div>
            </div>

            {{-- Donut --}}
            <div id="chartAreaDonut">
                <div class="ds-donut-wrap">
                    <div class="ds-donut-inner">
                        <canvas id="mainChart"></canvas>
                        <div class="ds-donut-center" id="donutCenter">
                            <span class="ds-donut-val" id="donutVal">—</span>
                            <span class="ds-donut-lbl" id="donutLbl">total</span>
                        </div>
                    </div>
                </div>
                <div id="mainLegend" class="ds-legend"></div>
                <div id="chartNoData" class="ds-chart-nodata" style="display:none;">
                    <i class="fas fa-chart-pie"></i><span>Sin datos para esta selección</span>
                </div>
            </div>

            {{-- Barras --}}
            <div id="chartAreaBar" style="display:none; padding:12px 16px 8px;">
                <canvas id="mainBarChart"></canvas>
            </div>

            {{-- Por sucursal --}}
            <div id="chartAreaBranch" style="display:none; padding:12px 16px 8px;">
                <canvas id="branchChart"></canvas>
            </div>
        </div>
    </div>
    @endif

    {{-- Alertas --}}
    <div class="{{ ($seeTI || $seeOtro) ? 'col-lg-5' : 'col-12' }}">
        <div class="corp-card h-100" style="border-top:3px solid #dc2626;">
            <div class="corp-card-header">
                <span class="corp-card-title">
                    <i class="fas fa-bell" style="color:#dc2626;"></i> Alertas
                </span>
                @if($alertTotal > 0)
                <span class="bs bs-danger">{{ $alertTotal }}</span>
                @endif
            </div>

            <div>
                @if($upcomingLoans->isNotEmpty())
                {{-- Cabecera de grupo: préstamos problemáticos --}}
                @if($overdueLoans > 0)
                <div style="padding:.35rem 1.25rem .2rem;display:flex;align-items:center;gap:6px;">
                    <span style="font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#dc2626;">
                        <i class="fas fa-exclamation-triangle mr-1"></i>Vencidos ({{ $overdueLoans }})
                    </span>
                </div>
                @foreach($upcomingLoans->filter(fn($l) => $l->daysRemaining() < 0) as $al)
                <a href="{{ route('tech.loans.show', $al) }}" class="ds-alert-item" style="text-decoration:none;">
                    <div class="ds-alert-icon ds-ai-danger"><i class="fas fa-laptop"></i></div>
                    <div style="flex:1;min-width:0;">
                        <div class="ds-alert-title" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            {{ $al->asset->internal_code }}
                            <small class="text-muted" style="font-weight:400;"> · {{ $al->asset->type?->name }}</small>
                        </div>
                        <div class="ds-alert-sub" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $al->collaborator->full_name }}</div>
                    </div>
                    <span class="ds-alert-val ds-alert-val-danger" style="font-size:.82rem;white-space:nowrap;">
                        {{ abs($al->daysRemaining()) }}d atrás
                    </span>
                </a>
                @endforeach
                @if($overdueLoans > $upcomingLoans->filter(fn($l) => $l->daysRemaining() < 0)->count())
                <div style="padding:.15rem 1.25rem .3rem;">
                    <a href="{{ route('tech.loans.index') }}" style="font-size:.67rem;color:#dc2626;text-decoration:none;">
                        + {{ $overdueLoans - $upcomingLoans->filter(fn($l) => $l->daysRemaining() < 0)->count() }} más vencidos →
                    </a>
                </div>
                @endif
                @endif

                @if($dueSoonLoans > 0)
                <div style="padding:.35rem 1.25rem .2rem;display:flex;align-items:center;gap:6px;">
                    <span style="font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#d97706;">
                        <i class="fas fa-clock mr-1"></i>Por vencer ({{ $dueSoonLoans }})
                    </span>
                </div>
                @foreach($upcomingLoans->filter(fn($l) => $l->daysRemaining() >= 0) as $al)
                <a href="{{ route('tech.loans.show', $al) }}" class="ds-alert-item" style="text-decoration:none;">
                    <div class="ds-alert-icon ds-ai-warn"><i class="fas fa-laptop"></i></div>
                    <div style="flex:1;min-width:0;">
                        <div class="ds-alert-title" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            {{ $al->asset->internal_code }}
                            <small class="text-muted" style="font-weight:400;"> · {{ $al->asset->type?->name }}</small>
                        </div>
                        <div class="ds-alert-sub" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $al->collaborator->full_name }}</div>
                    </div>
                    <span class="ds-alert-val ds-alert-val-warn" style="font-size:.82rem;white-space:nowrap;">
                        {{ $al->daysRemaining() === 0 ? 'Hoy' : $al->daysRemaining().'d' }}
                    </span>
                </a>
                @endforeach
                @if($dueSoonLoans > $upcomingLoans->filter(fn($l) => $l->daysRemaining() >= 0)->count())
                <div style="padding:.15rem 1.25rem .3rem;">
                    <a href="{{ route('tech.loans.index') }}" style="font-size:.67rem;color:#d97706;text-decoration:none;">
                        + {{ $dueSoonLoans - $upcomingLoans->filter(fn($l) => $l->daysRemaining() >= 0)->count() }} más →
                    </a>
                </div>
                @endif
                @endif
                @endif

                @if($actasBorrador > 0)
                <div class="ds-alert-item">
                    <div class="ds-alert-icon ds-ai-info"><i class="fas fa-file-alt"></i></div>
                    <div style="flex:1;">
                        <div class="ds-alert-title">Actas en borrador</div>
                        <div class="ds-alert-sub">Sin enviar al colaborador</div>
                    </div>
                    <span class="ds-alert-val">{{ $actasBorrador }}</span>
                </div>
                @endif

                @if($actasPendingSign > 0)
                <div class="ds-alert-item">
                    <div class="ds-alert-icon ds-ai-warn"><i class="fas fa-pen-alt"></i></div>
                    <div style="flex:1;">
                        <div class="ds-alert-title">Actas pendientes de firma</div>
                        <div class="ds-alert-sub">Enviadas / parcialmente firmadas</div>
                    </div>
                    <span class="ds-alert-val ds-alert-val-warn">{{ $actasPendingSign }}</span>
                </div>
                @endif

                @if($inMaintenance > 0)
                <div class="ds-alert-item">
                    <div class="ds-alert-icon ds-ai-muted"><i class="fas fa-tools"></i></div>
                    <div style="flex:1;">
                        <div class="ds-alert-title">En mantenimiento</div>
                        <div class="ds-alert-sub">Activos temporalmente no disponibles</div>
                    </div>
                    <span class="ds-alert-val">{{ $inMaintenance }}</span>
                </div>
                @endif

                @if($alertTotal === 0)
                <div class="ds-alert-empty">
                    <i class="fas fa-check-circle fa-lg"></i>
                    <span>Sin alertas activas</span>
                </div>
                @endif
            </div>

            <div class="ds-alerts-footer">
                <div class="ds-af-stat"><div class="ds-af-val">{{ $totalAssets }}</div><div class="ds-af-lbl">Total</div></div>
                <div class="ds-af-sep"></div>
                <div class="ds-af-stat"><div class="ds-af-val">{{ $tiAssets }}</div><div class="ds-af-lbl">TI</div></div>
                <div class="ds-af-sep"></div>
                <div class="ds-af-stat"><div class="ds-af-val">{{ $otroAssets }}</div><div class="ds-af-lbl">Otros</div></div>
                <div class="ds-af-sep"></div>
                <div class="ds-af-stat"><div class="ds-af-val">{{ $totalCollaborators }}</div><div class="ds-af-lbl">Colab.</div></div>
                <div class="ds-af-sep"></div>
                <div class="ds-af-stat"><div class="ds-af-val">{{ $activeLoans }}</div><div class="ds-af-lbl">Préstamos</div></div>
            </div>
        </div>
    </div>

</div>

{{-- ══════════════════════════════════════════════
     PRÉSTAMOS PRÓXIMOS A VENCER
══════════════════════════════════════════════ --}}
@if($upcomingLoans->isNotEmpty())
<div class="corp-card mb-3">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-exchange-alt" style="color:#0891b2;"></i> Préstamos Próximos a Vencer
        </span>
        <span class="bs bs-info">{{ $upcomingLoans->count() }}</span>
    </div>
    <div class="card-body py-2 px-3">
        <div class="row">
            @foreach($upcomingLoans as $loan)
            @php
                $days      = $loan->daysRemaining();
                $totalDays = max(1, $loan->start_date->diffInDays($loan->end_date));
                $usedDays  = $loan->start_date->diffInDays(now()->min($loan->end_date));
                $pct       = min(100, round($usedDays / $totalDays * 100));
                $bc        = $days < 0 ? '#dc2626' : ($pct >= 85 ? '#f97316' : ($pct >= 60 ? '#eab308' : '#16a34a'));
                $bText     = $days < 0 ? 'Vencido' : ($days === 0 ? 'Hoy' : "{$days}d");
            @endphp
            <div class="col-md-6 col-lg-4 mb-2">
                <div class="ds-loan-card" style="border-left-color:{{ $bc }};">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <code style="font-size:.74rem;color:var(--corp-primary);">{{ $loan->asset->internal_code }}</code>
                            <small class="d-block text-muted" style="font-size:.67rem;">{{ $loan->asset->type?->name }}</small>
                        </div>
                        <span class="ds-loan-badge" style="color:{{ $bc }};border-color:{{ $bc }};">{{ $bText }}</span>
                    </div>
                    <div style="font-size:.74rem;font-weight:700;color:var(--corp-text);margin-bottom:4px;">
                        <i class="fas fa-user" style="color:#9ca3af;font-size:.6rem;"></i>
                        {{ $loan->collaborator->full_name }}
                    </div>
                    <div class="d-flex justify-content-between mb-2" style="font-size:.66rem;color:#6b7280;">
                        <span>{{ $loan->start_date->format('d/m/Y') }}</span>
                        <span>{{ $loan->end_date->format('d/m/Y') }}</span>
                    </div>
                    <div style="height:3px;background:#e5e7eb;border-radius:4px;overflow:hidden;">
                        <div style="height:100%;width:{{ $pct }}%;background:{{ $bc }};border-radius:4px;"></div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- ══════════════════════════════════════════════
     FILA: AXI WIDGET + ACTIVIDAD RECIENTE + TOP TIPOS
══════════════════════════════════════════════ --}}
<div class="row">

    {{-- AXI Mini Widget --}}
    <div class="col-lg-4 mb-3">
        <div class="corp-card h-100" style="border-top:3px solid #7c3aed;">
            <div class="corp-card-header" style="background:linear-gradient(135deg,#0d1b2a 0%,#1e1035 100%);border-bottom-color:#2d1b69;">
                <span class="corp-card-title" style="color:#fff;">
                    <img src="{{ asset('img/axi/axi-face.png') }}" alt="AXI"
                         style="width:22px;height:22px;object-fit:contain;border-radius:50%;margin-right:4px;flex-shrink:0;"
                         onerror="this.outerHTML='<span style=\'display:inline-flex;width:22px;height:22px;border-radius:50%;background:#7c3aed;align-items:center;justify-content:center;margin-right:4px;\'><i class=\'fas fa-robot\' style=\'font-size:.6rem;color:#fff;\'></i></span>'">
                    AXI — Asistente IA
                </span>
                <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:20px;font-size:.62rem;font-weight:700;background:rgba(124,58,237,.2);color:#c4b5fd;border:1px solid rgba(124,58,237,.35);">
                    <span style="width:5px;height:5px;border-radius:50%;background:#a78bfa;display:inline-block;animation:dsPulse 2s ease infinite;"></span> IA
                </span>
            </div>
            <div style="padding:1.1rem 1.25rem;">
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:1rem;">
                    <img src="{{ asset('img/axi/axi-full.png') }}" alt="AXI"
                         style="width:56px;height:56px;object-fit:contain;flex-shrink:0;"
                         onerror="this.outerHTML='<div style=\'width:56px;height:56px;border-radius:14px;background:linear-gradient(135deg,#5b21b6,#7c3aed);display:flex;align-items:center;justify-content:center;flex-shrink:0;\'><i class=\'fas fa-robot\' style=\'color:#fff;font-size:1.3rem;\'></i></div>'">
                    <div>
                        <div style="font-size:.85rem;font-weight:800;color:var(--corp-text);line-height:1.1;">AXVOS Inventory AI</div>
                        <div style="font-size:.7rem;color:var(--corp-muted);margin-top:2px;">Asistente inteligente de activos</div>
                    </div>
                </div>
                <p style="font-size:.76rem;color:var(--corp-muted);margin-bottom:1rem;line-height:1.55;">
                    Consulta el inventario, genera reportes y obtén respuestas instantáneas sobre activos, asignaciones y estados.
                </p>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    @foreach(['¿Cuántos portátiles disponibles hay?', '¿Qué activos tiene el colaborador X?', 'Muestra préstamos vencidos'] as $suggestion)
                    <a href="{{ route('ai.hub') }}?q={{ urlencode($suggestion) }}"
                       style="display:flex;align-items:center;gap:7px;padding:5px 10px;border-radius:8px;background:var(--corp-bg);border:1px solid var(--corp-border);font-size:.72rem;color:var(--corp-muted);text-decoration:none;transition:all .12s;"
                       onmouseover="this.style.borderColor='#00b4d8';this.style.color='#0077b6';"
                       onmouseout="this.style.borderColor='var(--corp-border)';this.style.color='var(--corp-muted)';">
                        <i class="fas fa-comment-alt" style="font-size:.6rem;opacity:.5;flex-shrink:0;"></i>
                        {{ $suggestion }}
                    </a>
                    @endforeach
                </div>
            </div>
            <div class="corp-card-footer" style="display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:.7rem;color:var(--corp-muted);"><span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:#16a34a;margin-right:4px;animation:dsPulse 2s ease infinite;"></span>Disponible</span>
                <a href="{{ route('ai.hub') }}" style="display:inline-flex;align-items:center;gap:4px;font-size:.72rem;font-weight:700;color:#00b4d8;text-decoration:none;">
                    Abrir AXI <i class="fas fa-arrow-right" style="font-size:.58rem;"></i>
                </a>
            </div>
        </div>
    </div>

    {{-- Actividad Reciente --}}
    <div class="col-lg-4 mb-3">
        <div class="corp-card h-100">
            <div class="corp-card-header">
                <span class="corp-card-title"><i class="fas fa-stream"></i> Actividad Reciente</span>
                @can('tech.history.view')
                <a href="{{ route('tech.history.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                    Ver todo <i class="fas fa-arrow-right ml-1"></i>
                </a>
                @endcan
            </div>
            @if($recentActivities->isEmpty())
                <div class="corp-empty">
                    <i class="fas fa-inbox"></i>
                    <h6>Sin actividad</h6>
                    <p>Aún no hay movimientos registrados.</p>
                </div>
            @else
                <div class="ds-timeline">
                    @foreach($recentActivities->take(6) as $aa)
                    @php
                        $returned = $aa->isReturned();
                        $time     = ($returned ? $aa->returned_at : $aa->assigned_at)?->diffForHumans();
                        $collName = $aa->assignment?->collaborator?->full_name
                            ?? ($aa->assignment?->area?->name ? 'Área: '.$aa->assignment->area->name : null);
                    @endphp
                    <div class="ds-tl-item">
                        <div class="ds-tl-dot {{ $returned ? 'ds-tl-return' : 'ds-tl-assign' }}">
                            <i class="fas {{ $returned ? 'fa-undo' : 'fa-plus' }}"></i>
                        </div>
                        <div class="ds-tl-line"></div>
                        <div class="ds-tl-body">
                            <div class="ds-tl-action">
                                <span class="ds-tl-tag {{ $returned ? 'ds-tl-tag-return' : 'ds-tl-tag-assign' }}">
                                    {{ $returned ? 'Dev.' : 'Asig.' }}
                                </span>
                                <code class="ds-tl-code">{{ $aa->asset->internal_code }}</code>
                            </div>
                            @if($collName)
                            <div class="ds-tl-who">
                                @if($aa->assignment?->collaborator)
                                    <a href="{{ route('collaborators.show', $aa->assignment->collaborator) }}" class="ds-tl-who-link">{{ $collName }}</a>
                                @else
                                    <span>{{ $collName }}</span>
                                @endif
                            </div>
                            @endif
                            <span class="ds-tl-time">{{ $time }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Top Tipos --}}
    <div class="col-lg-4 mb-3">
        <div class="corp-card h-100">
            <div class="corp-card-header">
                <span class="corp-card-title"><i class="fas fa-tag"></i> Top Tipos de Activos</span>
                <div class="d-flex align-items-center" style="gap:4px;">
                    <div class="ds-filter-tabs" id="typesCatTabs">
                        @if($seeTI)
                        <button class="ds-ft active" data-cat="ti"   onclick="axTypesChart.setCat('ti',this)">TI</button>
                        @endif
                        @if($seeOtro)
                        <button class="ds-ft {{ !$seeTI ? 'active' : '' }}" data-cat="otro" onclick="axTypesChart.setCat('otro',this)">Otros</button>
                        @endif
                    </div>
                    <button class="ds-ct-btn active" id="typeBtnBar"   onclick="axTypesChart.setType('bar',this)"      title="Barras"><i class="fas fa-bars"></i></button>
                    <button class="ds-ct-btn"        id="typeBtnDonut" onclick="axTypesChart.setType('doughnut',this)" title="Anillos"><i class="fas fa-circle-notch"></i></button>
                </div>
            </div>
            <div style="padding:10px;">
                <div id="typesChartWrap" style="padding:4px 6px;">
                    <canvas id="typesChart" style="max-height:200px;"></canvas>
                </div>
                <div id="typesNoData" class="ds-chart-nodata" style="display:none;">
                    <i class="fas fa-tag"></i><span>Sin datos de tipos</span>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- ══════════════════════════════════════════════
     PANEL FLOTANTE DE PERSONALIZACIÓN
══════════════════════════════════════════════ --}}
<style>
@keyframes axPanelIn { from{opacity:0;transform:translateY(8px)} to{opacity:1;transform:none} }
.ax-mod-row { display:flex;align-items:center;gap:8px;padding:4px 0; }
.ax-mod-swatch {
    width:22px;height:22px;border-radius:5px;flex-shrink:0;cursor:pointer;
    border:2px solid transparent;transition:transform .12s,border-color .12s;
    position:relative;overflow:hidden;
}
.ax-mod-swatch input[type=color] {
    position:absolute;inset:-4px;width:calc(100%+8px);height:calc(100%+8px);
    opacity:0;cursor:pointer;border:none;
}
.ax-mod-name { font-size:.77rem;color:var(--corp-text-2);flex:1; }
.ax-mod-hex  { font-size:.68rem;color:var(--corp-muted);font-family:monospace;min-width:54px; }
.ax-seg-btn {
    flex:1;padding:5px 0;border-radius:7px;font-size:.74rem;font-weight:600;
    border:1.5px solid var(--corp-border);background:var(--corp-bg);
    color:var(--corp-muted);cursor:pointer;transition:all .13s;
}
.ax-seg-btn.active { background:var(--corp-primary);border-color:var(--corp-primary);color:#fff; }
.ax-grp-label {
    font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;
    color:var(--corp-muted-light);padding:8px 0 4px;border-bottom:1px solid var(--corp-border);
    margin-bottom:2px;
}
</style>

<div id="axThemePanel" style="position:fixed;bottom:24px;right:20px;z-index:9999;
     display:flex;flex-direction:column;align-items:flex-end;gap:8px;">

    {{-- Botón toggle --}}
    <button id="axThemeToggleBtn" onclick="axThemePanelToggle()"
        style="width:44px;height:44px;border-radius:50%;
               background:var(--corp-primary);color:#fff;
               border:none;cursor:pointer;
               box-shadow:0 4px 18px rgba(0,0,0,.22);
               display:flex;align-items:center;justify-content:center;
               font-size:1rem;transition:transform .2s,box-shadow .2s;"
        onmouseenter="this.style.transform='scale(1.1)'" onmouseleave="this.style.transform='scale(1)'"
        title="Personalizar apariencia">
        <i class="fas fa-palette"></i>
    </button>

    {{-- Panel --}}
    <div id="axThemePanelBox" style="
        display:none;
        background:var(--corp-surface);
        border:1px solid var(--corp-border);
        border-radius:14px;
        box-shadow:0 10px 40px rgba(0,0,0,.2);
        width:272px;
        max-height:82vh;
        overflow-y:auto;
        padding:14px 14px 12px;
        font-size:.8rem;
        animation:axPanelIn .15s ease;
    ">

        {{-- Encabezado --}}
        <div style="font-weight:700;font-size:.84rem;color:var(--corp-text);margin-bottom:12px;
                    display:flex;justify-content:space-between;align-items:center;">
            <span><i class="fas fa-sliders-h mr-1" style="color:var(--corp-primary);"></i> Personalización</span>
            <button onclick="axThemePanelToggle()"
                style="background:none;border:none;cursor:pointer;color:var(--corp-muted);
                       font-size:1.1rem;line-height:1;padding:0;">&times;</button>
        </div>

        {{-- Modo oscuro --}}
        <div style="display:flex;align-items:center;justify-content:space-between;
                    margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid var(--corp-border);">
            <span style="color:var(--corp-text-2);font-weight:600;">
                <i class="fas fa-moon mr-1"></i> Modo oscuro
            </span>
            <label style="position:relative;display:inline-block;width:38px;height:22px;cursor:pointer;margin:0;">
                <input type="checkbox" id="axDarkToggle" onchange="axDarkChange(this.checked)"
                       style="opacity:0;width:0;height:0;position:absolute;">
                <span id="axDarkSlider" style="position:absolute;inset:0;border-radius:22px;
                    background:var(--corp-border-dark);transition:.2s;">
                    <span id="axDarkKnob" style="position:absolute;left:3px;top:3px;
                        width:16px;height:16px;border-radius:50%;background:#fff;transition:.2s;
                        box-shadow:0 1px 3px rgba(0,0,0,.2);"></span>
                </span>
            </label>
        </div>

        {{-- Preset AXVOS --}}
        <div style="margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid var(--corp-border);">
            <div style="color:var(--corp-text-2);font-weight:600;margin-bottom:7px;">
                <i class="fas fa-tint mr-1"></i> Colores
            </div>
            <button id="axBtnAxvos" onclick="axApplyAxvosPreset()"
                style="width:100%;padding:7px 10px;border-radius:8px;cursor:pointer;
                       background:linear-gradient(135deg,#0086a0,#00b4d8);
                       border:2px solid transparent;color:#fff;
                       font-size:.78rem;font-weight:700;letter-spacing:.04em;
                       display:flex;align-items:center;justify-content:center;gap:7px;
                       transition:box-shadow .15s,transform .13s;
                       box-shadow:0 3px 12px rgba(0,180,216,.3);"
                onmouseenter="this.style.transform='translateY(-1px)';this.style.boxShadow='0 5px 18px rgba(0,180,216,.45)'"
                onmouseleave="this.style.transform='';this.style.boxShadow='0 3px 12px rgba(0,180,216,.3)'"
                title="Aplicar color de marca AXVOS a toda la app">
                <span style="font-size:1rem;">⬡</span>
                AXVOS — Cyan
                <span style="width:14px;height:14px;border-radius:50%;background:#fff;opacity:.3;"></span>
            </button>
        </div>

        {{-- Selector modo color --}}
        <div style="margin-bottom:10px;">
            <div style="color:var(--corp-text-2);font-weight:600;margin-bottom:7px;font-size:.75rem;text-transform:uppercase;letter-spacing:.05em;">
                Personalizado
            </div>
            <div style="display:flex;gap:5px;">
                <button id="axSegUnified" class="ax-seg-btn active" onclick="axSetColorMode('unified')">
                    <i class="fas fa-circle mr-1"></i> Unificado
                </button>
                <button id="axSegCustom" class="ax-seg-btn" onclick="axSetColorMode('custom')">
                    <i class="fas fa-th-large mr-1"></i> Por módulo
                </button>
            </div>
        </div>

        {{-- Sección: Color unificado --}}
        <div id="axPanelUnified" style="margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid var(--corp-border);">
            <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:8px;">
                @foreach(['#0f4c81','#1d4ed8','#7c3aed','#dc2626','#d97706','#16a34a','#0891b2','#059669','#9333ea','#b45309'] as $sw)
                <button onclick="axPickColor('{{ $sw }}')" data-color="{{ $sw }}"
                    style="width:24px;height:24px;border-radius:6px;border:2px solid transparent;
                           background:{{ $sw }};cursor:pointer;transition:transform .12s,border-color .12s;"
                    title="{{ $sw }}"></button>
                @endforeach
            </div>
            <input type="color" id="axColorPicker" value="#0f4c81" onchange="axPickColor(this.value)"
                   style="width:100%;height:28px;border:1px solid var(--corp-border);
                          border-radius:7px;cursor:pointer;background:none;padding:2px;">
        </div>

        {{-- Sección: Por módulo --}}
        <div id="axPanelCustom" style="display:none;margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid var(--corp-border);">

            <div class="ax-grp-label"><i class="fas fa-laptop mr-1"></i> Tecnología TI</div>
            <div class="ax-mod-row">
                <div class="ax-mod-swatch" id="sw-ti-assets" style="background:#1d4ed8;">
                    <input type="color" value="#1d4ed8" onchange="axModColor('ti-assets',this.value,this.parentElement)">
                </div>
                <span class="ax-mod-name">Activos TI</span>
                <span class="ax-mod-hex" id="hex-ti-assets">#1d4ed8</span>
            </div>
            <div class="ax-mod-row">
                <div class="ax-mod-swatch" id="sw-ti-assignments" style="background:#16a34a;">
                    <input type="color" value="#16a34a" onchange="axModColor('ti-assignments',this.value,this.parentElement)">
                </div>
                <span class="ax-mod-name">Asignaciones TI</span>
                <span class="ax-mod-hex" id="hex-ti-assignments">#16a34a</span>
            </div>
            <div class="ax-mod-row">
                <div class="ax-mod-swatch" id="sw-ti-loans" style="background:#0891b2;">
                    <input type="color" value="#0891b2" onchange="axModColor('ti-loans',this.value,this.parentElement)">
                </div>
                <span class="ax-mod-name">Préstamos TI</span>
                <span class="ax-mod-hex" id="hex-ti-loans">#0891b2</span>
            </div>
            <div class="ax-mod-row">
                <div class="ax-mod-swatch" id="sw-ti-disposals" style="background:#dc2626;">
                    <input type="color" value="#dc2626" onchange="axModColor('ti-disposals',this.value,this.parentElement)">
                </div>
                <span class="ax-mod-name">Bajas TI</span>
                <span class="ax-mod-hex" id="hex-ti-disposals">#dc2626</span>
            </div>

            <div class="ax-grp-label" style="margin-top:4px;"><i class="fas fa-boxes mr-1"></i> Otros Activos</div>
            <div class="ax-mod-row">
                <div class="ax-mod-swatch" id="sw-otro-assets" style="background:#d97706;">
                    <input type="color" value="#d97706" onchange="axModColor('otro-assets',this.value,this.parentElement)">
                </div>
                <span class="ax-mod-name">Activos Otros</span>
                <span class="ax-mod-hex" id="hex-otro-assets">#d97706</span>
            </div>
            <div class="ax-mod-row">
                <div class="ax-mod-swatch" id="sw-otro-assignments" style="background:#7c3aed;">
                    <input type="color" value="#7c3aed" onchange="axModColor('otro-assignments',this.value,this.parentElement)">
                </div>
                <span class="ax-mod-name">Asignaciones Otros</span>
                <span class="ax-mod-hex" id="hex-otro-assignments">#7c3aed</span>
            </div>
            <div class="ax-mod-row">
                <div class="ax-mod-swatch" id="sw-otro-loans" style="background:#0891b2;">
                    <input type="color" value="#0891b2" onchange="axModColor('otro-loans',this.value,this.parentElement)">
                </div>
                <span class="ax-mod-name">Préstamos Otros</span>
                <span class="ax-mod-hex" id="hex-otro-loans">#0891b2</span>
            </div>
            <div class="ax-mod-row">
                <div class="ax-mod-swatch" id="sw-otro-disposals" style="background:#dc2626;">
                    <input type="color" value="#dc2626" onchange="axModColor('otro-disposals',this.value,this.parentElement)">
                </div>
                <span class="ax-mod-name">Bajas Otros</span>
                <span class="ax-mod-hex" id="hex-otro-disposals">#dc2626</span>
            </div>

            <div class="ax-grp-label" style="margin-top:4px;"><i class="fas fa-cog mr-1"></i> Sistema</div>
            <div class="ax-mod-row">
                <div class="ax-mod-swatch" id="sw-admin" style="background:#0f4c81;">
                    <input type="color" value="#0f4c81" onchange="axModColor('admin',this.value,this.parentElement)">
                </div>
                <span class="ax-mod-name">Administración</span>
                <span class="ax-mod-hex" id="hex-admin">#0f4c81</span>
            </div>
            <div class="ax-mod-row">
                <div class="ax-mod-swatch" id="sw-axi" style="background:#00b4d8;">
                    <input type="color" value="#00b4d8" onchange="axModColor('axi',this.value,this.parentElement)">
                </div>
                <span class="ax-mod-name">AXI (IA)</span>
                <span class="ax-mod-hex" id="hex-axi">#00b4d8</span>
            </div>
        </div>

        {{-- Reset --}}
        <button onclick="axResetThemeFull()"
            style="width:100%;padding:6px;border-radius:7px;
                   background:var(--corp-bg);border:1px solid var(--corp-border);
                   color:var(--corp-muted);font-size:.73rem;cursor:pointer;">
            <i class="fas fa-undo mr-1"></i> Restablecer valores
        </button>
    </div>
</div>

@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>
<script>
/* ── Domain tab switcher ──────────────────────────────── */
function dsDomain(btn, domain) {
    document.querySelectorAll('.ds-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    // KPI visibility
    document.querySelectorAll('.ds-kpi-row [data-domain]').forEach(el => {
        const d = el.dataset.domain;
        el.style.display = (domain === 'all' || domain === 'auditoria' || d === 'all' || d === domain) ? '' : 'none';
    });
    // Update chart domain
    const chartDomain = domain === 'ti' ? 'ti' : domain === 'otro' ? 'otro' : 'all';
    // sync chart tabs
    document.querySelectorAll('#chartDomainTabs .ds-ft').forEach(b => {
        b.classList.toggle('active', b.dataset.domain === chartDomain);
    });
    axChart.state.domain = chartDomain;
    axChart.state.statusFilter = [];
    axChart.render();
    if (_dsCurrentBranch) dsRefreshData();
}

/* ── Chart data ───────────────────────────────────────── */
let _tiData      = @json($tiByStatus   ?? []);
let _otroData    = @json($otroByStatus ?? []);
let _branchData  = {};
let _dsCurrentBranch = '';
const _modData  = @json($assignmentsByModality ?? []);

const DEFAULT_COLORS = {
    'Disponible':'#16a34a','Asignado':'#1d4ed8','Mantenimiento':'#d97706',
    'En Garantía':'#0ea5e9','En Traslado':'#0891b2','En Bodega':'#64748b',
    'Baja':'#dc2626','Donado':'#374151','Vendido':'#111827','Préstamo':'#7c3aed'
};
const MOD_COLORS = {'remoto':'#1d4ed8','presencial':'#16a34a','hibrido':'#d97706'};
const MOD_LABELS = {'remoto':'Remoto','presencial':'Presencial','hibrido':'Mixto'};
const ASG_GROUPS = {
    'Disponible':  {g:'Disponible',   c:'#16a34a'},
    'Asignado':    {g:'Asignado',     c:'#1d4ed8'},
    'Préstamo':    {g:'En Préstamo',  c:'#7c3aed'},
    'Mantenimiento':{g:'Mantenimiento',c:'#d97706'},
    'En Garantía': {g:'Mantenimiento',c:'#d97706'},
    'En Traslado': {g:'En Tránsito',  c:'#0891b2'},
    'En Bodega':   {g:'En Bodega',    c:'#64748b'},
    'Baja':        {g:'Dados de Baja',c:'#dc2626'},
    'Donado':      {g:'Dados de Baja',c:'#dc2626'},
    'Vendido':     {g:'Dados de Baja',c:'#dc2626'},
};

const axChart = {
    state: { domain:'all', group:'status', type:'doughnut', statusFilter:[] },
    colors: Object.assign({}, DEFAULT_COLORS),
    _donut: null, _bar: null, _branch: null,

    init() {
        const saved = JSON.parse(localStorage.getItem('axvos_chart') || '{}');
        if (saved.domain) this.state.domain = saved.domain;
        if (saved.type)   this.state.type   = saved.type;
        const sc = JSON.parse(localStorage.getItem('axvos_chart_colors') || '{}');
        Object.assign(this.colors, sc);
        this._syncUI();
        this.render();
    },

    _syncUI() {
        const bar   = document.getElementById('btnBar');
        const donut = document.getElementById('btnDonut');
        if (bar)   bar.classList.toggle('active',   this.state.type === 'bar');
        if (donut) donut.classList.toggle('active', this.state.type === 'doughnut');
        document.querySelectorAll('#chartDomainTabs .ds-ft').forEach(b => {
            b.classList.toggle('active', b.dataset.domain === this.state.domain);
        });
    },

    setDomain(btn) {
        document.querySelectorAll('#chartDomainTabs .ds-ft').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        this.state.domain = btn.dataset.domain;
        this.state.statusFilter = [];
        localStorage.setItem('axvos_chart', JSON.stringify(this.state));
        this.render();
    },

    setType(type, btn) {
        this.state.type = type;
        const bar   = document.getElementById('btnBar');
        const donut = document.getElementById('btnDonut');
        if (bar)   bar.classList.toggle('active',   type === 'bar');
        if (donut) donut.classList.toggle('active', type === 'doughnut');
        localStorage.setItem('axvos_chart', JSON.stringify(this.state));
        this.render();
    },

    _getRawData() {
        if (this.state.domain === 'ti')   return _tiData;
        if (this.state.domain === 'otro') return _otroData;
        // merge all
        const merged = {};
        [_tiData, _otroData].forEach(src => {
            Object.entries(src).forEach(([k,v]) => { merged[k] = (merged[k] || 0) + v; });
        });
        return merged;
    },

    _buildDataset() {
        const raw = this._getRawData();
        let labels = [], values = [], colors = [];
        const sf = this.state.statusFilter;
        Object.entries(raw).forEach(([k,v]) => {
            if (sf.length && !sf.includes(k)) return;
            labels.push(k);
            values.push(v);
            colors.push(this.colors[k] || '#94a3b8');
        });
        return { labels, values, colors, total: values.reduce((a,b)=>a+b,0) };
    },

    render() {
        const donutArea  = document.getElementById('chartAreaDonut');
        const barArea    = document.getElementById('chartAreaBar');
        const branchArea = document.getElementById('chartAreaBranch');
        const noData     = document.getElementById('chartNoData');
        const isDonut    = this.state.type === 'doughnut';
        const isBranch   = this.state.domain === 'branch';

        if (branchArea) branchArea.style.display = isBranch ? '' : 'none';
        if (donutArea)  donutArea.style.display  = (!isBranch && isDonut)  ? '' : 'none';
        if (barArea)    barArea.style.display    = (!isBranch && !isDonut) ? '' : 'none';

        if (isBranch) {
            if (!Object.keys(_branchData).length) this._fetchAndRenderBranch();
            else this._renderBranch();
            return;
        }
        if (isDonut) this._renderDonut();
        else         this._renderBar();
    },

    _renderDonut() {
        const d     = this._buildDataset();
        const noData= document.getElementById('chartNoData');
        const wrap  = document.querySelector('.ds-donut-wrap');
        if (!d.total) {
            if (noData) noData.style.display = '';
            if (wrap)   wrap.style.display   = 'none';
            if (this._donut) { this._donut.destroy(); this._donut = null; }
            this._renderLegend([]);
            return;
        }
        if (noData) noData.style.display = 'none';
        if (wrap)   wrap.style.display   = '';
        if (this._donut) { this._donut.destroy(); this._donut = null; }
        const ctx = document.getElementById('mainChart');
        if (!ctx) return;
        const valEl = document.getElementById('donutVal');
        const lblEl = document.getElementById('donutLbl');
        if (valEl) valEl.textContent = d.total;
        if (lblEl) lblEl.textContent = 'total';
        const _ct1 = axChartTheme();
        this._donut = new Chart(ctx, {
            type: 'doughnut',
            data: { labels: d.labels, datasets: [{ data: d.values, backgroundColor: d.colors, borderWidth: 2, borderColor: _ct1.borderColor }] },
            options: {
                cutoutPercentage: 60, maintainAspectRatio: true,
                legend: { display: false },
                tooltips: {
                    callbacks: { label: (item, dd) => { const v = dd.datasets[0].data[item.index]; const pct = d.total > 0 ? Math.round(v/d.total*100):0; return ` ${dd.labels[item.index]}: ${v} (${pct}%)`; } },
                    backgroundColor: _ct1.tooltipBg, titleFontSize:10, bodyFontSize:10, cornerRadius:5,
                },
                animation: { duration: 350 }
            }
        });
        this._renderLegend(d);
    },

    _renderBar() {
        const d = this._buildDataset();
        const noData = document.getElementById('chartNoData');
        if (!d.total) {
            if (noData) noData.style.display = '';
            if (this._bar) { this._bar.destroy(); this._bar = null; }
            return;
        }
        if (noData) noData.style.display = 'none';
        if (this._bar) { this._bar.destroy(); this._bar = null; }
        const ctx = document.getElementById('mainBarChart');
        if (!ctx) return;
        const h = Math.max(80, d.labels.length * 28 + 20);
        ctx.style.height = h + 'px';
        ctx.style.maxHeight = 'none';
        const barArea = document.getElementById('chartAreaBar');
        if (barArea) barArea.style.height = (h + 32) + 'px';
        const _ct2 = axChartTheme();
        this._bar = new Chart(ctx, {
            type: 'horizontalBar',
            data: { labels: d.labels, datasets: [{ data: d.values, backgroundColor: d.colors.map(c=>c+'dd'), borderColor: d.colors, borderWidth:1.5, borderSkipped:'left', barThickness:18 }] },
            options: {
                maintainAspectRatio: false, legend: { display: false },
                layout: { padding: {left:4, right:14, top:4, bottom:4} },
                scales: {
                    xAxes: [{ ticks: { beginAtZero:true, stepSize:1, fontSize:9, fontColor:'#94a3b8', callback: v => Number.isInteger(v)?v:'' }, gridLines: { color: _ct2.gridColor } }],
                    yAxes: [{ ticks: { fontSize:10, fontColor: _ct2.tickColor, padding:3 }, gridLines: { display:false } }]
                },
                tooltips: {
                    callbacks: { label: (item, dd) => { const v = dd.datasets[0].data[item.index]; const pct = d.total > 0 ? Math.round(v/d.total*100):0; return `  ${v} (${pct}%)`; } },
                    backgroundColor: _ct2.tooltipBg, titleFontSize:10, bodyFontSize:10, cornerRadius:5,
                },
                animation: { duration: 350 }
            }
        });
    },

    _renderLegend(d) {
        const wrap = document.getElementById('mainLegend');
        if (!wrap) return;
        if (!d || !d.labels || !d.labels.length) { wrap.innerHTML = ''; return; }
        const sf = this.state.statusFilter;
        wrap.innerHTML = d.labels.map((lbl, i) => {
            const faded = sf.length && !sf.includes(lbl) ? ' ds-leg-faded' : '';
            return `<span class="ds-leg-item${faded}" onclick="axChart._toggleStatus('${lbl}')">
                <span class="ds-leg-dot" style="background:${d.colors[i]}"></span>
                ${lbl} <span style="font-weight:700;color:var(--corp-text);">${d.values[i]}</span>
            </span>`;
        }).join('');
    },

    _toggleStatus(name) {
        const sf = this.state.statusFilter;
        const idx = sf.indexOf(name);
        if (idx >= 0) sf.splice(idx, 1);
        else          sf.push(name);
        this.render();
    },

    _fetchAndRenderBranch() {
        const bar = document.getElementById('dsLoadBar');
        if (bar) bar.classList.add('ds-loading');
        const params = new URLSearchParams({ domain: 'all', branch_breakdown: '1' });
        fetch('{{ route("dashboard.data") }}?' + params.toString())
            .then(r => r.json())
            .then(d => {
                _branchData = d.charts.branchBreakdown || {};
                this._renderBranch();
                if (bar) bar.classList.remove('ds-loading');
            })
            .catch(() => { if (bar) bar.classList.remove('ds-loading'); });
    },

    _renderBranch() {
        const canvas = document.getElementById('branchChart');
        if (!canvas) return;
        if (this._branch) { this._branch.destroy(); this._branch = null; }

        const branches = Object.keys(_branchData);
        if (!branches.length) {
            const area = document.getElementById('chartAreaBranch');
            if (area) area.innerHTML = '<div class="ds-chart-nodata"><i class="fas fa-map-marker-alt"></i><span>Sin datos por sucursal</span></div>';
            return;
        }

        const SKIP = ['Baja','Donado','Vendido'];
        const allStatuses = [...new Set(
            branches.flatMap(b => Object.keys(_branchData[b]))
        )].filter(s => !SKIP.includes(s));

        branches.sort((a, b) => {
            const ta = Object.values(_branchData[a]).reduce((s, v) => s + v, 0);
            const tb = Object.values(_branchData[b]).reduce((s, v) => s + v, 0);
            return tb - ta;
        });

        const h = Math.max(100, branches.length * 30 + 50);
        canvas.style.height = h + 'px'; canvas.style.maxHeight = 'none';
        const area = document.getElementById('chartAreaBranch');
        if (area) area.style.height = (h + 50) + 'px';

        const _ct = axChartTheme();
        this._branch = new Chart(canvas, {
            type: 'horizontalBar',
            data: {
                labels: branches,
                datasets: allStatuses.map(s => ({
                    label: s,
                    data: branches.map(b => _branchData[b][s] || 0),
                    backgroundColor: (this.colors[s] || '#94a3b8') + 'cc',
                    borderColor:      this.colors[s] || '#94a3b8',
                    borderWidth: 1.5, borderSkipped: 'left', barThickness: 14,
                }))
            },
            options: {
                maintainAspectRatio: false,
                legend: { display: true, position: 'bottom',
                    labels: { fontSize: 9, padding: 10, fontColor: _ct.tickColor, usePointStyle: true }
                },
                layout: { padding: { left: 4, right: 14, top: 4, bottom: 4 } },
                scales: {
                    xAxes: [{ stacked: true, ticks: { beginAtZero: true, fontSize: 9, fontColor: '#94a3b8', callback: v => Number.isInteger(v) ? v : '' }, gridLines: { color: _ct.gridColor } }],
                    yAxes: [{ stacked: true, ticks: { fontSize: 10, fontColor: _ct.tickColor, padding: 3 }, gridLines: { display: false } }]
                },
                tooltips: { mode: 'index', intersect: false,
                    backgroundColor: _ct.tooltipBg, titleFontSize: 10, bodyFontSize: 10, cornerRadius: 5
                },
                animation: { duration: 350 }
            }
        });
    }
};

/* ── Types chart ──────────────────────────────────────── */
let _tiTypesData   = @json($topAssetTypes ?? []);
let _otroTypesData = @json($topOtroTypes  ?? []);
const TYPE_COLORS = ['#00b4d8','#1d4ed8','#16a34a','#d97706','#7c3aed','#0891b2','#dc2626','#374151'];

const axTypesChart = {
    state: { cat: '{{ $seeTI ? "ti" : "otro" }}', type: 'bar' },
    _chart: null,

    setCat(cat, btn) {
        this.state.cat = cat;
        document.querySelectorAll('#typesCatTabs .ds-ft').forEach(b => b.classList.remove('active'));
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
        const labels = Object.keys(raw), values = Object.values(raw);
        const colors = labels.map((_, i) => TYPE_COLORS[i % TYPE_COLORS.length]);
        return { labels, values, colors, total: values.reduce((a,b)=>a+b,0) };
    },

    render() {
        const d      = this.getData();
        const noData = document.getElementById('typesNoData');
        const wrap   = document.getElementById('typesChartWrap');
        if (!d.total) {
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
            ctx.style.height = '180px'; ctx.style.maxHeight = '180px';
            if (wrap) wrap.style.height = '';
            const _ct3 = axChartTheme();
            this._chart = new Chart(ctx, {
                type: 'doughnut',
                data: { labels: d.labels, datasets: [{ data: d.values, backgroundColor: d.colors, borderWidth:2, borderColor: _ct3.borderColor }] },
                options: { cutoutPercentage:58, maintainAspectRatio:false, legend:{display:false}, animation:{duration:350},
                    tooltips:{ callbacks:{label:(item,dd)=>{ const v=dd.datasets[0].data[item.index]; const pct=d.total>0?Math.round(v/d.total*100):0; return ` ${dd.labels[item.index]}: ${v} (${pct}%)`; }}, backgroundColor: _ct3.tooltipBg,titleFontSize:10,bodyFontSize:10,cornerRadius:5 }
                }
            });
        } else {
            const h = Math.max(80, d.labels.length * 26 + 20);
            ctx.style.height = h + 'px'; ctx.style.maxHeight = 'none';
            if (wrap) wrap.style.height = (h+24)+'px';
            const _ct4 = axChartTheme();
            this._chart = new Chart(ctx, {
                type: 'horizontalBar',
                data: { labels: d.labels, datasets: [{ data: d.values, backgroundColor: d.colors.map(c=>c+'dd'), borderColor:d.colors, borderWidth:1.5, borderSkipped:'left', barThickness:16 }] },
                options: { maintainAspectRatio:false, legend:{display:false},
                    layout:{padding:{left:4,right:12,top:4,bottom:4}},
                    scales:{ xAxes:[{ticks:{beginAtZero:true,stepSize:1,fontSize:9,fontColor:'#94a3b8',callback:v=>Number.isInteger(v)?v:''},gridLines:{color: _ct4.gridColor}}], yAxes:[{ticks:{fontSize:10,fontColor: _ct4.tickColor,padding:3},gridLines:{display:false}}] },
                    tooltips:{ callbacks:{label:(item,dd)=>{ const v=dd.datasets[0].data[item.index]; const pct=d.total>0?Math.round(v/d.total*100):0; return `  ${v} (${pct}%)`; }}, backgroundColor: _ct4.tooltipBg,titleFontSize:10,bodyFontSize:10,cornerRadius:5 },
                    animation:{duration:350}
                }
            });
        }
    },

    init() { this.render(); }
};

/* ── Branch filter & AJAX refresh ────────────────────────── */
function dsChangeBranch(val) {
    _dsCurrentBranch = val;
    const sel = document.getElementById('dsBranchSel');
    if (sel) sel.classList.toggle('ds-active', !!val);
    if (axChart.state.domain !== 'branch') dsRefreshData();
}

async function dsRefreshData() {
    const bar = document.getElementById('dsLoadBar');
    if (bar) bar.classList.add('ds-loading');
    const domain = axChart.state.domain === 'branch' ? 'all' : axChart.state.domain;
    const params = new URLSearchParams({ domain });
    if (_dsCurrentBranch) params.set('branch_id', _dsCurrentBranch);
    try {
        const res  = await fetch('{{ route("dashboard.data") }}?' + params.toString());
        const data = await res.json();

        dsUpdateKpi('kpi-total', data.kpis.total);
        dsUpdateKpi('kpi-ti',    data.kpis.ti);
        dsUpdateKpi('kpi-otro',  data.kpis.otro);
        dsUpdateKpi('kpi-asgn',  data.kpis.assignments);
        dsUpdateKpi('kpi-asgno', data.kpis.otroAssignments);
        dsUpdateKpi('kpi-loans', data.kpis.loans);

        _tiData   = data.charts.tiByStatus   || {};
        _otroData = data.charts.otroByStatus || {};
        if (data.charts.topTiTypes)   _tiTypesData   = data.charts.topTiTypes;
        if (data.charts.topOtroTypes) _otroTypesData = data.charts.topOtroTypes;
        if (data.charts.branchBreakdown) _branchData  = data.charts.branchBreakdown;

        axChart.render();
        axTypesChart.render();
    } catch(e) { console.warn('dsRefreshData failed', e); }
    if (bar) bar.classList.remove('ds-loading');
}

function dsUpdateKpi(id, val) {
    if (val === null || val === undefined) return;
    const el = document.getElementById(id);
    if (!el) return;
    const v = el.querySelector('.ds-kpi-val');
    if (v) v.textContent = val;
}

/* ── Theme-aware chart colors ─────────────────────────────────── */
function axChartTheme() {
    var dark = document.documentElement.getAttribute('data-theme') === 'dark';
    return {
        tickColor:    dark ? '#94a3b8' : '#374151',
        gridColor:    dark ? 'rgba(255,255,255,.05)' : 'rgba(0,0,0,.04)',
        borderColor:  dark ? '#1e293b' : '#ffffff',
        tooltipBg:    'rgba(13,27,42,.92)',
    };
}

/* ── Init ─────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
    axChart.init();
    axTypesChart.init();
    setTimeout(() => document.querySelectorAll('.alert.show').forEach(el => el.classList.remove('show')), 4000);
    axThemePanelRestoreState();
});

/* ── Theme panel ──────────────────────────────────────── */
const AX_MOD_DEFAULTS = {
    'ti-assets':        '#1d4ed8',
    'ti-assignments':   '#16a34a',
    'ti-loans':         '#0891b2',
    'ti-disposals':     '#dc2626',
    'otro-assets':      '#d97706',
    'otro-assignments': '#7c3aed',
    'otro-loans':       '#0891b2',
    'otro-disposals':   '#dc2626',
    'axi':              '#00b4d8',
    'admin':            '#0f4c81',
};

function axApplyAxvosPreset() {
    var cyan = '#00b4d8';
    // 1. Modo unificado
    axSetModuleMode('unified');
    axSetColorModeUI('unified');
    // 2. Color primario AXVOS cyan
    axSetPrimary(cyan);
    if (window.axApplyTheme) axApplyTheme({ primary: cyan });
    // 3. Limpiar colores por módulo (vuelven al default)
    var mods = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
    mods.colors = {};
    localStorage.setItem('axvos_modules', JSON.stringify(mods));
    // 4. Actualizar UI
    var p = document.getElementById('axColorPicker');
    if (p) p.value = cyan;
    axSwatchHighlight(cyan);
    // 5. Feedback visual en el botón
    var btn = document.getElementById('axBtnAxvos');
    if (btn) {
        var orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check mr-1"></i> ¡Aplicado!';
        btn.style.background = 'linear-gradient(135deg,#059669,#16a34a)';
        btn.style.boxShadow  = '0 3px 12px rgba(22,163,74,.4)';
        setTimeout(function() {
            btn.innerHTML = orig;
            btn.style.background = 'linear-gradient(135deg,#0086a0,#00b4d8)';
            btn.style.boxShadow  = '0 3px 12px rgba(0,180,216,.3)';
        }, 1400);
    }
}

function axThemePanelRestoreState() {
    var th   = JSON.parse(localStorage.getItem('axvos_theme')   || '{}');
    var mods = JSON.parse(localStorage.getItem('axvos_modules') || '{}');

    // Dark mode
    if (th.dark) {
        var cb = document.getElementById('axDarkToggle');
        var sl = document.getElementById('axDarkSlider');
        var kn = document.getElementById('axDarkKnob');
        if (cb) cb.checked = true;
        if (sl) sl.style.background = 'var(--corp-primary)';
        if (kn) kn.style.transform  = 'translateX(16px)';
    }

    // Color mode
    var mode = (mods.mode === 'custom') ? 'custom' : 'unified';
    axSetColorModeUI(mode);

    // Unified picker
    var hex = th.primary || '#0f4c81';
    var p = document.getElementById('axColorPicker');
    if (p) p.value = hex;
    axSwatchHighlight(hex);

    // Per-module swatches
    var savedColors = (mods.colors) || {};
    Object.keys(AX_MOD_DEFAULTS).forEach(function(key) {
        var color = savedColors[key] || AX_MOD_DEFAULTS[key];
        axUpdateModSwatch(key, color);
    });
}

function axThemePanelToggle() {
    var box = document.getElementById('axThemePanelBox');
    box.style.display = box.style.display !== 'none' ? 'none' : 'block';
}

function axDarkChange(isDark) {
    axSetDark(isDark);
    var sl = document.getElementById('axDarkSlider');
    var kn = document.getElementById('axDarkKnob');
    if (sl) sl.style.background = isDark ? 'var(--corp-primary)' : '';
    if (kn) kn.style.transform  = isDark ? 'translateX(16px)'   : 'translateX(0)';
    // Re-render charts with correct dark/light colors
    setTimeout(function () {
        if (window.axChart)      axChart.render();
        if (window.axTypesChart) axTypesChart.render();
    }, 80);
}

function axSetColorMode(mode) {
    axSetModuleMode(mode);          // hub-css API
    axSetColorModeUI(mode);
    // If switching to unified, apply current primary to all
    if (mode === 'unified') {
        var th = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
        axSetPrimary(th.primary || '#0f4c81');
    }
}

function axSetColorModeUI(mode) {
    var uBtn = document.getElementById('axSegUnified');
    var cBtn = document.getElementById('axSegCustom');
    var uBox = document.getElementById('axPanelUnified');
    var cBox = document.getElementById('axPanelCustom');
    if (!uBtn) return;
    if (mode === 'custom') {
        uBtn.classList.remove('active'); cBtn.classList.add('active');
        uBox.style.display = 'none';    cBox.style.display = 'block';
    } else {
        uBtn.classList.add('active');   cBtn.classList.remove('active');
        uBox.style.display = 'block';   cBox.style.display = 'none';
    }
}

function axPickColor(hex) {
    axSetPrimary(hex);
    if (window.axApplyTheme) axApplyTheme({ primary: hex });
    var p = document.getElementById('axColorPicker');
    if (p) p.value = hex;
    axSwatchHighlight(hex);
}

function axSwatchHighlight(hex) {
    document.querySelectorAll('[data-color]').forEach(function(s) {
        var m = s.dataset.color === hex;
        s.style.borderColor = m ? 'rgba(0,0,0,.5)' : 'transparent';
        s.style.transform   = m ? 'scale(1.18)'    : 'scale(1)';
    });
    // Marcar botón AXVOS si el color es el cyan de marca
    var btn = document.getElementById('axBtnAxvos');
    if (btn) {
        var isAxvos = (hex === '#00b4d8');
        btn.style.outline = isAxvos ? '3px solid rgba(0,180,216,.6)' : 'none';
        btn.style.outlineOffset = isAxvos ? '2px' : '';
    }
}

function axModColor(key, hex, swatchEl) {
    axApplyModuleColor(key, hex);   // hub-css API — saves + applies on matching pages
    axUpdateModSwatch(key, hex);
}

function axUpdateModSwatch(key, hex) {
    var sw  = document.getElementById('sw-'  + key);
    var hx  = document.getElementById('hex-' + key);
    if (sw) {
        sw.style.background = hex;
        var inp = sw.querySelector('input[type=color]');
        if (inp) inp.value = hex;
    }
    if (hx) hx.textContent = hex;
}

function axResetThemeFull() {
    axResetTheme();
    // Dark toggle
    var cb = document.getElementById('axDarkToggle');
    if (cb) cb.checked = false;
    var sl = document.getElementById('axDarkSlider');
    if (sl) sl.style.background = '';
    var kn = document.getElementById('axDarkKnob');
    if (kn) kn.style.transform = '';
    // Unified picker
    var p = document.getElementById('axColorPicker');
    if (p) p.value = '#0f4c81';
    axSwatchHighlight('');
    // Mode
    axSetColorModeUI('unified');
    // Module swatches back to defaults
    Object.keys(AX_MOD_DEFAULTS).forEach(function(k) {
        axUpdateModSwatch(k, AX_MOD_DEFAULTS[k]);
    });
}

document.addEventListener('click', function(e) {
    var panel = document.getElementById('axThemePanel');
    if (panel && !panel.contains(e.target)) {
        var box = document.getElementById('axThemePanelBox');
        if (box) box.style.display = 'none';
    }
});
</script>
@stop
