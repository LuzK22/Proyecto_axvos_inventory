@extends('adminlte::page')
@section('title', 'Gestor Documental')

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb" style="list-style:none;padding:0;margin:0;display:flex;gap:4px;font-size:.8rem;color:#64748b;">
        <li><a href="{{ route('dashboard') }}" style="color:#64748b;text-decoration:none;">Dashboard</a></li>
        <li style="opacity:.4;margin:0 2px;">/</li>
        <li style="color:#1e293b;font-weight:600;">Gestor Documental</li>
    </ul>
    <a href="{{ route('dashboard') }}" class="hub-back-btn"><i class="fas fa-arrow-left"></i> Volver</a>
</div>
@stop

@section('content')

{{-- ── Cabecera ───────────────────────────────────────────────────── --}}
<div class="admin-section-header mod-docs mb-4">
    <div class="d-flex align-items-center">
        <div class="asc-icon mr-3">
            <i class="fas fa-folder-open"></i>
        </div>
        <div class="flex-grow-1">
            <h5 class="asc-title">Gestor Documental</h5>
            <p class="asc-subtitle">Repositorio de actas · Auditoría ISO 27001 — {{ now()->format('d/m/Y') }}</p>
        </div>
        <span class="hub-module-tag hub-tag-docs ml-3">Documentos</span>
        @can('actas.create')
        <a href="{{ route('actas.create') }}" class="btn-corp btn-corp-primary btn-corp-sm ml-2">
            <i class="fas fa-plus"></i> Nueva Acta
        </a>
        @endcan
    </div>
</div>

{{-- ── Acceso rápido global — 3 tarjetas superiores ──────────────── --}}
<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <a href="{{ route('actas.index') }}" class="admin-module-card">
            <span class="amc-icon" style="background:#eff6ff;border-color:#bfdbfe;">
                <i class="fas fa-file-alt" style="color:#4361c2;"></i>
            </span>
            <div class="amc-body">
                <div class="amc-title">Todas las Actas</div>
                <div class="amc-sub">Repositorio completo TI + Otros</div>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>
    <div class="col-md-4 mb-3">
        <a href="{{ route('actas.index', ['filter' => 'pending']) }}" class="admin-module-card">
            <span class="amc-icon" style="background:#fef9ec;border-color:#fde68a;">
                <i class="fas fa-pen-nib" style="color:#c07a18;"></i>
            </span>
            <div class="amc-body">
                <div class="amc-title">Pendientes de Firma</div>
                <div class="amc-sub">Actas en espera de aprobación</div>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>
    <div class="col-md-4 mb-3">
        <a href="{{ route('actas.index', ['filter' => 'signed']) }}" class="admin-module-card">
            <span class="amc-icon" style="background:#f0fdf4;border-color:#bbf7d0;">
                <i class="fas fa-check-circle" style="color:#2d8a4e;"></i>
            </span>
            <div class="amc-body">
                <div class="amc-title">Archivo General</div>
                <div class="amc-sub">Actas firmadas y auditadas</div>
            </div>
            <i class="fas fa-chevron-right amc-arrow"></i>
        </a>
    </div>
</div>

{{-- ── Repositorio por categoría ────────────────────────────────── --}}
<div class="row">

    {{-- Activos TI --}}
    <div class="col-lg-6 mb-4">
        <div class="doc-repo-card">
            <div class="doc-repo-header" style="border-left:3px solid #4361c2;">
                <span class="amc-icon mr-3" style="background:#eff6ff;border-color:#bfdbfe;">
                    <i class="fas fa-laptop" style="color:#4361c2;"></i>
                </span>
                <div>
                    <div class="doc-repo-title">Activos TI</div>
                    <div class="doc-repo-sub">Documentos de equipos tecnológicos</div>
                </div>
            </div>
            <div class="doc-repo-body">

                <a href="{{ route('actas.index', ['category' => 'TI', 'type' => 'entrega']) }}" class="doc-row">
                    <span class="doc-row-dot" style="background:#eff6ff;border:1px solid #bfdbfe;">
                        <i class="fas fa-hand-holding" style="color:#4361c2;font-size:.7rem;"></i>
                    </span>
                    <span class="doc-row-name">Actas de Entrega</span>
                    <span class="doc-row-tag" style="color:#4361c2;background:#eff6ff;">ENTREGA</span>
                    <i class="fas fa-chevron-right doc-row-arrow"></i>
                </a>

                <a href="{{ route('actas.index', ['category' => 'TI', 'type' => 'devolucion']) }}" class="doc-row">
                    <span class="doc-row-dot" style="background:#fef9ec;border:1px solid #fde68a;">
                        <i class="fas fa-undo" style="color:#c07a18;font-size:.7rem;"></i>
                    </span>
                    <span class="doc-row-name">Actas de Devolución</span>
                    <span class="doc-row-tag" style="color:#c07a18;background:#fef9ec;">DEVOLUCIÓN</span>
                    <i class="fas fa-chevron-right doc-row-arrow"></i>
                </a>

                <a href="{{ route('actas.index', ['category' => 'TI', 'type' => 'prestamo']) }}" class="doc-row">
                    <span class="doc-row-dot" style="background:#ecfeff;border:1px solid #a5f3fc;">
                        <i class="fas fa-handshake" style="color:#1098ad;font-size:.7rem;"></i>
                    </span>
                    <span class="doc-row-name">Cartas de Préstamo</span>
                    <span class="doc-row-tag" style="color:#1098ad;background:#ecfeff;">PRÉSTAMO</span>
                    <i class="fas fa-chevron-right doc-row-arrow"></i>
                </a>

                <a href="{{ route('actas.index', ['category' => 'TI', 'filter' => 'signed']) }}" class="doc-row doc-row-archive">
                    <span class="doc-row-dot" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <i class="fas fa-archive" style="color:#64748b;font-size:.7rem;"></i>
                    </span>
                    <span class="doc-row-name" style="color:#64748b;">Archivo TI</span>
                    <span class="doc-row-tag" style="color:#94a3b8;background:#f1f5f9;">FIRMADAS</span>
                    <i class="fas fa-chevron-right doc-row-arrow"></i>
                </a>

            </div>
        </div>
    </div>

    {{-- Otros Activos --}}
    <div class="col-lg-6 mb-4">
        <div class="doc-repo-card">
            <div class="doc-repo-header" style="border-left:3px solid #64748b;">
                <span class="amc-icon mr-3" style="background:#f8fafc;border-color:#e2e8f0;">
                    <i class="fas fa-boxes" style="color:#475569;"></i>
                </span>
                <div>
                    <div class="doc-repo-title">Otros Activos</div>
                    <div class="doc-repo-sub">Mobiliario, equipos de oficina y enseres</div>
                </div>
            </div>
            <div class="doc-repo-body">

                <a href="{{ route('actas.index', ['category' => 'OTRO', 'type' => 'entrega']) }}" class="doc-row">
                    <span class="doc-row-dot" style="background:#eff6ff;border:1px solid #bfdbfe;">
                        <i class="fas fa-hand-holding" style="color:#4361c2;font-size:.7rem;"></i>
                    </span>
                    <span class="doc-row-name">Actas de Entrega</span>
                    <span class="doc-row-tag" style="color:#4361c2;background:#eff6ff;">ENTREGA</span>
                    <i class="fas fa-chevron-right doc-row-arrow"></i>
                </a>

                <a href="{{ route('actas.index', ['category' => 'OTRO', 'type' => 'devolucion']) }}" class="doc-row">
                    <span class="doc-row-dot" style="background:#fef9ec;border:1px solid #fde68a;">
                        <i class="fas fa-undo" style="color:#c07a18;font-size:.7rem;"></i>
                    </span>
                    <span class="doc-row-name">Actas de Devolución</span>
                    <span class="doc-row-tag" style="color:#c07a18;background:#fef9ec;">DEVOLUCIÓN</span>
                    <i class="fas fa-chevron-right doc-row-arrow"></i>
                </a>

                <a href="{{ route('actas.index', ['category' => 'OTRO', 'type' => 'prestamo']) }}" class="doc-row">
                    <span class="doc-row-dot" style="background:#ecfeff;border:1px solid #a5f3fc;">
                        <i class="fas fa-handshake" style="color:#1098ad;font-size:.7rem;"></i>
                    </span>
                    <span class="doc-row-name">Cartas de Préstamo</span>
                    <span class="doc-row-tag" style="color:#1098ad;background:#ecfeff;">PRÉSTAMO</span>
                    <i class="fas fa-chevron-right doc-row-arrow"></i>
                </a>

                <a href="{{ route('actas.index', ['category' => 'OTRO', 'filter' => 'signed']) }}" class="doc-row doc-row-archive">
                    <span class="doc-row-dot" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <i class="fas fa-archive" style="color:#64748b;font-size:.7rem;"></i>
                    </span>
                    <span class="doc-row-name" style="color:#64748b;">Archivo Otros</span>
                    <span class="doc-row-tag" style="color:#94a3b8;background:#f1f5f9;">FIRMADAS</span>
                    <i class="fas fa-chevron-right doc-row-arrow"></i>
                </a>

            </div>
        </div>
    </div>

</div>

@stop

@section('css')
@include('partials.hub-css')
<style>
/* ── Cards de acceso rápido (fila superior) — usa admin-module-card ── */
.admin-module-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 15px 18px;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    text-decoration: none !important;
    color: #1e293b !important;
    box-shadow: 0 1px 3px rgba(0,0,0,.05);
    transition: box-shadow .15s, border-color .15s, transform .15s;
    height: 100%;
}
.admin-module-card:hover {
    box-shadow: 0 4px 14px rgba(0,0,0,.09);
    border-color: #94a3b8;
    transform: translateY(-2px);
    text-decoration: none !important;
    color: #1e293b !important;
}
.amc-icon {
    width: 40px; height: 40px;
    border-radius: 9px;
    border: 1px solid #e2e8f0;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; font-size: 1rem;
}
.amc-body  { flex: 1; }
.amc-title { font-size: .86rem; font-weight: 700; color: #1e293b; line-height: 1.2; }
.amc-sub   { font-size: .72rem; color: #64748b; margin-top: 2px; }
.amc-arrow { font-size: .65rem; color: #cbd5e1; flex-shrink: 0; transition: color .12s, transform .12s; }
.admin-module-card:hover .amc-arrow { color: #64748b; transform: translateX(3px); }

/* ── Tarjetas de repositorio ─────────────────────────────────────── */
.doc-repo-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 1px 4px rgba(0,0,0,.05);
}
.doc-repo-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 18px;
    background: #fafbfc;
    border-bottom: 1px solid #f1f5f9;
}
.doc-repo-title { font-size: .88rem; font-weight: 700; color: #1e293b; }
.doc-repo-sub   { font-size: .71rem; color: #94a3b8; margin-top: 1px; }

/* ── Filas de tipo de documento ──────────────────────────────────── */
.doc-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 18px;
    border-bottom: 1px solid #f8fafc;
    text-decoration: none !important;
    color: #1e293b !important;
    transition: background .1s;
}
.doc-row:last-child { border-bottom: none; }
.doc-row:hover { background: #f8fafc; }
.doc-row-archive { background: #fafbfc; }
.doc-row-archive:hover { background: #f1f5f9; }
.doc-row-dot {
    width: 28px; height: 28px;
    border-radius: 7px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.doc-row-name  { flex: 1; font-size: .83rem; font-weight: 600; color: #334155; }
.doc-row-tag {
    font-size: .65rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: .06em;
    padding: 2px 7px; border-radius: 4px; white-space: nowrap;
}
.doc-row-arrow {
    font-size: .6rem; color: #cbd5e1; flex-shrink: 0;
    transition: color .1s, transform .1s;
}
.doc-row:hover .doc-row-arrow { color: #94a3b8; transform: translateX(2px); }
</style>
@stop
