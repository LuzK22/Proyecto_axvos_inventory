@extends('adminlte::page')
@section('title', 'Auditoría Global')

@section('css')
@include('partials._corp-styles')
<style>
.audit-section-card {
    background: var(--corp-surface);
    border: 1px solid var(--corp-border);
    border-radius: var(--corp-radius);
    box-shadow: var(--corp-shadow);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.audit-section-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 18px;
    border-bottom: 1px solid var(--corp-border);
    background: var(--corp-bg);
}
.audit-section-icon {
    width: 38px;
    height: 38px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 1rem;
}
.audit-section-title {
    font-size: .88rem;
    font-weight: 700;
    color: var(--corp-text);
    line-height: 1.2;
}
.audit-section-sub {
    font-size: .72rem;
    color: var(--corp-muted-light);
    margin-top: 1px;
}
.audit-section-body { flex: 1; }
.audit-module-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 18px;
    border-bottom: 1px solid var(--corp-border);
    text-decoration: none !important;
    color: var(--corp-text) !important;
    transition: background .12s ease;
}
.audit-module-row:last-child { border-bottom: none; }
.audit-module-row:hover { background: var(--corp-bg); }
.audit-module-icon {
    width: 34px;
    height: 34px;
    border-radius: 7px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: .9rem;
}
.audit-module-info { flex: 1; }
.audit-module-info strong {
    display: block;
    font-size: .84rem;
    font-weight: 600;
    color: var(--corp-text);
    line-height: 1.2;
}
.audit-module-info small { font-size: .74rem; color: var(--corp-muted); }
.audit-module-arrow { font-size: .6rem; color: var(--corp-border-dark); flex-shrink: 0; }
.audit-module-row:hover .audit-module-arrow { color: var(--corp-muted); }
</style>
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li class="active">Auditoría Global</li>
    </ul>
    <small class="text-muted" style="font-size:.74rem;">{{ now()->format('d/m/Y') }}</small>
</div>
@stop

@section('content')
@include('partials._alerts')

{{-- ── KPI Strip ───────────────────────────────────────────────────────── --}}
<div class="corp-card mb-4">
    <div style="padding:.75rem 1.25rem;">
        <div class="row text-center" style="gap:0;">

            <div class="col audit-kpi-cell" style="border-right:1px solid var(--corp-border);">
                <div style="font-size:1.55rem;font-weight:900;line-height:1;color:var(--corp-text);">{{ number_format($stats['total_assets']) }}</div>
                <div style="font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--corp-muted);margin-top:3px;">Activos registrados</div>
            </div>

            <div class="col audit-kpi-cell" style="border-right:1px solid var(--corp-border);">
                <div style="font-size:1.55rem;font-weight:900;line-height:1;color:var(--corp-primary);">{{ number_format($stats['ti_assets']) }}</div>
                <div style="font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--corp-muted);margin-top:3px;">Activos TI</div>
            </div>

            <div class="col audit-kpi-cell" style="border-right:1px solid var(--corp-border);">
                <div style="font-size:1.55rem;font-weight:900;line-height:1;color:#6d28d9;">{{ number_format($stats['otro_assets']) }}</div>
                <div style="font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--corp-muted);margin-top:3px;">Otros activos</div>
            </div>

            <div class="col audit-kpi-cell" style="border-right:1px solid var(--corp-border);">
                <div style="font-size:1.55rem;font-weight:900;line-height:1;color:#16a34a;">{{ number_format($stats['active_assignments']) }}</div>
                <div style="font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--corp-muted);margin-top:3px;">Asignaciones activas</div>
            </div>

            <div class="col audit-kpi-cell" style="border-right:1px solid var(--corp-border);">
                <div style="font-size:1.55rem;font-weight:900;line-height:1;color:#d97706;">{{ number_format($stats['active_loans']) }}</div>
                <div style="font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--corp-muted);margin-top:3px;">Préstamos activos</div>
            </div>

            <div class="col audit-kpi-cell">
                @if($stats['overdue_loans'] > 0)
                    <div style="font-size:1.55rem;font-weight:900;line-height:1;color:#dc2626;">{{ number_format($stats['overdue_loans']) }}</div>
                    <div style="font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;margin-top:3px;">
                        <span class="bs bs-danger" style="font-size:.6rem;">Vencidos</span>
                    </div>
                @else
                    <div style="font-size:1.55rem;font-weight:900;line-height:1;color:#16a34a;">0</div>
                    <div style="font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#16a34a;margin-top:3px;">Sin vencidos</div>
                @endif
            </div>

        </div>
    </div>
</div>

{{-- ── Módulos de auditoría ────────────────────────────────────────────── --}}
<div class="row">

    {{-- COLUMNA IZQUIERDA: Inventario --}}
    <div class="col-lg-4 mb-4">
        <div class="audit-section-card h-100">
            <div class="audit-section-header">
                <span class="audit-section-icon" style="background:#eff6ff;">
                    <i class="fas fa-layer-group" style="color:#1d4ed8;"></i>
                </span>
                <div>
                    <div class="audit-section-title">Inventario</div>
                    <div class="audit-section-sub">{{ $stats['total_assets'] }} activos en total</div>
                </div>
            </div>
            <div class="audit-section-body">

                <a href="{{ route('audit.hub', ['tab' => 'ti']) }}" class="audit-module-row">
                    <span class="audit-module-icon" style="background:#dbeafe;">
                        <i class="fas fa-laptop" style="color:#1d4ed8;"></i>
                    </span>
                    <span class="audit-module-info">
                        <strong>Activos TI</strong>
                        <small>{{ $stats['ti_assets'] }} equipos registrados</small>
                    </span>
                    <i class="fas fa-chevron-right audit-module-arrow"></i>
                </a>

                <a href="{{ route('audit.hub', ['tab' => 'otros']) }}" class="audit-module-row">
                    <span class="audit-module-icon" style="background:#ede9fe;">
                        <i class="fas fa-boxes" style="color:#6d28d9;"></i>
                    </span>
                    <span class="audit-module-info">
                        <strong>Otros Activos</strong>
                        <small>{{ $stats['otro_assets'] }} activos registrados</small>
                    </span>
                    <i class="fas fa-chevron-right audit-module-arrow"></i>
                </a>

                <a href="{{ route('audit.hub', ['tab' => 'bajas']) }}" class="audit-module-row">
                    <span class="audit-module-icon" style="background:#fee2e2;">
                        <i class="fas fa-archive" style="color:#b91c1c;"></i>
                    </span>
                    <span class="audit-module-info">
                        <strong>Bajas</strong>
                        <small>Dados de baja, donados o vendidos</small>
                    </span>
                    <i class="fas fa-chevron-right audit-module-arrow"></i>
                </a>

            </div>
        </div>
    </div>

    {{-- COLUMNA CENTRO: Movimientos --}}
    <div class="col-lg-4 mb-4">
        <div class="audit-section-card h-100">
            <div class="audit-section-header">
                <span class="audit-section-icon" style="background:#f0fdf4;">
                    <i class="fas fa-exchange-alt" style="color:#15803d;"></i>
                </span>
                <div>
                    <div class="audit-section-title">Movimientos</div>
                    <div class="audit-section-sub">Asignaciones, préstamos y log</div>
                </div>
            </div>
            <div class="audit-section-body">

                <a href="{{ route('audit.hub', ['tab' => 'asignaciones']) }}" class="audit-module-row">
                    <span class="audit-module-icon" style="background:#dcfce7;">
                        <i class="fas fa-user-check" style="color:#15803d;"></i>
                    </span>
                    <span class="audit-module-info">
                        <strong>Asignaciones</strong>
                        <small>{{ $stats['active_assignments'] }} asignaciones activas</small>
                    </span>
                    <i class="fas fa-chevron-right audit-module-arrow"></i>
                </a>

                <a href="{{ route('audit.hub', ['tab' => 'prestamos']) }}" class="audit-module-row">
                    <span class="audit-module-icon" style="background:#fefce8;">
                        <i class="fas fa-handshake" style="color:#a16207;"></i>
                    </span>
                    <span class="audit-module-info">
                        <strong>Préstamos</strong>
                        <small>
                            {{ $stats['active_loans'] }} activos
                            @if($stats['overdue_loans'] > 0)
                                &nbsp;<span class="bs bs-danger" style="font-size:.6rem;">{{ $stats['overdue_loans'] }} vencidos</span>
                            @endif
                        </small>
                    </span>
                    <i class="fas fa-chevron-right audit-module-arrow"></i>
                </a>

                <a href="{{ route('audit.hub', ['tab' => 'log']) }}" class="audit-module-row">
                    <span class="audit-module-icon" style="background:#f1f5f9;">
                        <i class="fas fa-history" style="color:#475569;"></i>
                    </span>
                    <span class="audit-module-info">
                        <strong>Log de Movimientos</strong>
                        <small>Historial de entregas y devoluciones</small>
                    </span>
                    <i class="fas fa-chevron-right audit-module-arrow"></i>
                </a>

            </div>
        </div>
    </div>

    {{-- COLUMNA DERECHA: Sistema y Seguridad --}}
    <div class="col-lg-4 mb-4">
        <div class="audit-section-card h-100">
            <div class="audit-section-header">
                <span class="audit-section-icon" style="background:#f8fafc;">
                    <i class="fas fa-shield-alt" style="color:var(--corp-text-2);"></i>
                </span>
                <div>
                    <div class="audit-section-title">Sistema y Seguridad</div>
                    <div class="audit-section-sub">Trazabilidad ISO 27001</div>
                </div>
            </div>
            <div class="audit-section-body">

                <a href="{{ route('audit.hub', ['tab' => 'actividad']) }}" class="audit-module-row">
                    <span class="audit-module-icon" style="background:#e0e7ff;">
                        <i class="fas fa-shield-alt" style="color:#4338ca;"></i>
                    </span>
                    <span class="audit-module-info">
                        <strong>Actividad del Sistema</strong>
                        <small>Log de acciones por usuario</small>
                    </span>
                    <i class="fas fa-chevron-right audit-module-arrow"></i>
                </a>

                <a href="{{ route('audit.hub', ['tab' => 'sesiones']) }}" class="audit-module-row">
                    <span class="audit-module-icon" style="background:#f1f5f9;">
                        <i class="fas fa-user-clock" style="color:#475569;"></i>
                    </span>
                    <span class="audit-module-info">
                        <strong>Sesiones de Usuarios</strong>
                        <small>IP, dispositivo, última actividad</small>
                    </span>
                    <i class="fas fa-chevron-right audit-module-arrow"></i>
                </a>

                <a href="{{ route('audit.hub', ['tab' => 'exportaciones']) }}" class="audit-module-row">
                    <span class="audit-module-icon" style="background:#f0fdf4;">
                        <i class="fas fa-download" style="color:#15803d;"></i>
                    </span>
                    <span class="audit-module-info">
                        <strong>Exportaciones</strong>
                        <small>Registro de descargas de datos</small>
                    </span>
                    <i class="fas fa-chevron-right audit-module-arrow"></i>
                </a>

            </div>
        </div>
    </div>

</div>

@stop
