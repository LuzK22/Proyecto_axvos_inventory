{{-- ═══════════════════════════════════════════════
     AXVOS CORP DESIGN SYSTEM — shared partial
     @include('partials._corp-styles')
═══════════════════════════════════════════════ --}}
<style>
/* ── Variables corporativas ───────────────────────────────────────── */
:root {
    --corp-primary:       #0f4c81;
    --corp-primary-soft:  #f0f7ff;
    --corp-primary-hover: #0d3f6d;
    --corp-accent:        #00b4d8;
    --corp-accent-soft:   #e0f7ff;
    --corp-border:        #e2e8f0;
    --corp-border-dark:   #cbd5e1;
    --corp-muted:         #64748b;
    --corp-muted-light:   #94a3b8;
    --corp-bg:            #f8fafc;
    --corp-surface:       #ffffff;
    --corp-text:          #1e293b;
    --corp-text-2:        #475569;
    --corp-radius:        0.75rem;
    --corp-radius-sm:     0.375rem;
    --corp-shadow:        0 1px 3px rgba(0,0,0,.06), 0 4px 6px -1px rgba(0,0,0,.04);
    --corp-shadow-md:     0 4px 6px -1px rgba(0,0,0,.08), 0 2px 4px -1px rgba(0,0,0,.04);
}

/* ── Card principal ───────────────────────────────────────────────── */
.corp-card {
    background: var(--corp-surface);
    border: 1px solid var(--corp-border);
    border-radius: var(--corp-radius);
    box-shadow: var(--corp-shadow);
    overflow: hidden;
}
.corp-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.85rem 1.25rem;
    background: var(--corp-surface);
    border-bottom: 1px solid var(--corp-border);
    flex-wrap: wrap;
    gap: .5rem;
}
.corp-card-title {
    display: flex;
    align-items: center;
    gap: .5rem;
    font-size: .85rem;
    font-weight: 700;
    color: var(--corp-text);
    margin: 0;
}
.corp-card-title i {
    color: var(--corp-primary);
    font-size: .85rem;
    width: 16px;
    text-align: center;
}
.corp-card-footer {
    padding: .6rem 1.25rem;
    background: var(--corp-bg);
    border-top: 1px solid var(--corp-border);
    font-size: .78rem;
    color: var(--corp-muted);
}

/* ── Tabla corporativa ─────────────────────────────────────────────── */
.corp-table {
    width: 100%;
    margin: 0;
    border-collapse: collapse;
}
.corp-table thead th {
    background: var(--corp-bg);
    color: var(--corp-muted);
    font-size: .72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    border-bottom: 2px solid var(--corp-border);
    padding: .6rem 1rem;
    white-space: nowrap;
}
.corp-table tbody td {
    padding: .8rem 1rem;
    vertical-align: middle;
    font-size: .85rem;
    color: var(--corp-text-2);
    border-bottom: 1px solid var(--corp-border);
}
.corp-table tbody tr:last-child td { border-bottom: none; }
.corp-table tbody tr:hover td { background: #fafcff; }
.corp-table .td-code {
    font-family: monospace;
    font-size: .82rem;
    font-weight: 700;
    color: var(--corp-primary);
}

/* ── Badges ────────────────────────────────────────────────────────── */
.bs { display: inline-flex; align-items: center; gap: 4px; padding: .2rem .55rem; border-radius: var(--corp-radius-sm); font-size: .72rem; font-weight: 600; border: 1px solid; white-space: nowrap; }
.bs-primary   { background: var(--corp-primary-soft); color: var(--corp-primary);  border-color: #c3ddf8; }
.bs-success   { background: #ecfdf5; color: #065f46;   border-color: #a7f3d0; }
.bs-danger    { background: #fff1f2; color: #9f1239;   border-color: #fecdd3; }
.bs-warning   { background: #fffbeb; color: #92400e;   border-color: #fde68a; }
.bs-info      { background: #f0f9ff; color: #0369a1;   border-color: #bae6fd; }
.bs-gray      { background: #f1f5f9; color: #475569;   border-color: #cbd5e1; }
.bs-purple    { background: #faf5ff; color: #6b21a8;   border-color: #e9d5ff; }
.bs-orange    { background: #fff7ed; color: #9a3412;   border-color: #fed7aa; }
.bs-teal      { background: #f0fdfa; color: #134e4a;   border-color: #99f6e4; }

/* ── Filtro bar ────────────────────────────────────────────────────── */
.corp-filter-card {
    background: var(--corp-surface);
    border: 1px solid var(--corp-border);
    border-radius: var(--corp-radius);
    padding: .7rem 1.25rem;
    box-shadow: var(--corp-shadow);
    margin-bottom: 1rem;
}
.corp-filter-card .form-control-sm,
.corp-filter-card select.form-control {
    border-color: var(--corp-border);
    border-radius: var(--corp-radius-sm);
    font-size: .82rem;
    color: var(--corp-text);
}
.corp-filter-card .form-control-sm:focus,
.corp-filter-card select.form-control:focus {
    border-color: var(--corp-accent);
    box-shadow: 0 0 0 2px rgba(0,180,216,.12);
}

/* ── Tabs de filtro (pills) ────────────────────────────────────────── */
.corp-tabs {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-wrap: wrap;
    margin-bottom: 1rem;
}
.corp-tab {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: .35rem .9rem;
    border-radius: 20px;
    font-size: .78rem;
    font-weight: 600;
    text-decoration: none !important;
    border: 1.5px solid var(--corp-border);
    background: var(--corp-surface);
    color: var(--corp-muted);
    transition: all .15s;
    cursor: pointer;
}
.corp-tab:hover { border-color: var(--corp-primary); color: var(--corp-primary); }
.corp-tab.active { background: var(--corp-primary); border-color: var(--corp-primary); color: #fff; }
.corp-tab .tab-count {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 18px; height: 18px; padding: 0 4px;
    border-radius: 9px;
    font-size: .65rem; font-weight: 700;
    background: rgba(255,255,255,.25);
    color: inherit;
}
.corp-tab:not(.active) .tab-count {
    background: var(--corp-bg);
    color: var(--corp-muted);
}

/* ── Avatar iniciales ──────────────────────────────────────────────── */
.corp-avatar {
    width: 36px; height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--corp-primary) 0%, #1d4ed8 100%);
    color: #fff;
    font-size: .78rem; font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    border: 2px solid #fff;
    box-shadow: 0 1px 3px rgba(15,76,129,.2);
}

/* ── Botones de acción ─────────────────────────────────────────────── */
.btn-corp {
    display: inline-flex; align-items: center; gap: 5px;
    padding: .35rem .85rem;
    border-radius: var(--corp-radius-sm);
    font-size: .8rem; font-weight: 600;
    transition: all .15s;
    border: none; cursor: pointer;
    text-decoration: none !important;
}
.btn-corp-primary {
    background: var(--corp-primary);
    color: #fff !important;
    box-shadow: 0 1px 3px rgba(15,76,129,.25);
}
.btn-corp-primary:hover { background: var(--corp-primary-hover); transform: translateY(-1px); box-shadow: 0 4px 10px rgba(15,76,129,.25); }
.btn-corp-outline {
    background: var(--corp-surface);
    color: var(--corp-muted) !important;
    border: 1.5px solid var(--corp-border) !important;
}
.btn-corp-outline:hover { border-color: var(--corp-primary) !important; color: var(--corp-primary) !important; }
.btn-corp-danger { background: #dc2626; color: #fff !important; box-shadow: 0 1px 3px rgba(220,38,38,.25); }
.btn-corp-danger:hover { background: #b91c1c; transform: translateY(-1px); }
.btn-corp-success { background: #16a34a; color: #fff !important; }
.btn-corp-success:hover { background: #15803d; transform: translateY(-1px); }
.btn-corp-sm { padding: .25rem .65rem; font-size: .75rem; }
.btn-corp-icon {
    width: 30px; height: 30px; padding: 0;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: var(--corp-radius-sm);
    background: var(--corp-surface);
    color: var(--corp-muted) !important;
    border: 1.5px solid var(--corp-border) !important;
    font-size: .75rem; transition: all .15s; text-decoration: none !important;
}
.btn-corp-icon:hover { border-color: var(--corp-primary) !important; color: var(--corp-primary) !important; }

/* ── Estado vacío ──────────────────────────────────────────────────── */
.corp-empty {
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    padding: 3rem 1rem; text-align: center;
    color: var(--corp-muted-light);
}
.corp-empty i { font-size: 2.5rem; opacity: .25; margin-bottom: .75rem; display: block; }
.corp-empty h6 { font-size: .9rem; font-weight: 700; color: var(--corp-muted); margin-bottom: .25rem; }
.corp-empty p  { font-size: .78rem; max-width: 280px; margin: 0 auto .75rem; }

/* ── Breadcrumb corp ───────────────────────────────────────────────── */
.corp-breadcrumb {
    display: flex; align-items: center; gap: 4px;
    font-size: .8rem; color: var(--corp-muted);
    list-style: none; padding: 0; margin: 0;
    flex-wrap: wrap;
}
.corp-breadcrumb li + li::before { content: '/'; margin-right: 4px; opacity: .4; }
.corp-breadcrumb a { color: var(--corp-muted); text-decoration: none; }
.corp-breadcrumb a:hover { color: var(--corp-primary); }
.corp-breadcrumb .active { color: var(--corp-text); font-weight: 600; }

/* ── KPI card ──────────────────────────────────────────────────────── */
.corp-kpi {
    background: var(--corp-surface);
    border: 1px solid var(--corp-border);
    border-radius: var(--corp-radius);
    box-shadow: var(--corp-shadow);
    padding: 1rem 1.25rem;
    display: flex; align-items: center; gap: .9rem;
    text-decoration: none !important;
    color: var(--corp-text) !important;
    transition: box-shadow .15s, transform .15s;
}
.corp-kpi:hover { box-shadow: var(--corp-shadow-md); transform: translateY(-2px); }
.corp-kpi-icon {
    width: 42px; height: 42px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem; flex-shrink: 0;
}
.corp-kpi-val { font-size: 1.6rem; font-weight: 900; line-height: 1; color: var(--corp-text); }
.corp-kpi-lbl { font-size: .67rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--corp-muted); white-space: nowrap; }

/* ── Utilidades ────────────────────────────────────────────────────── */
.gap-2 { gap: .5rem; }
.gap-3 { gap: .75rem; }
.text-corp-primary { color: var(--corp-primary) !important; }
.text-corp-muted   { color: var(--corp-muted)   !important; }
.fw-700 { font-weight: 700; }

/* ══════════════════════════════════════════════════════════════════
   MODO OSCURO — paleta slate suave, cobertura total AdminLTE 3
   ══════════════════════════════════════════════════════════════════ */
[data-theme="dark"] {
    /* No se cambia --corp-primary: el usuario elige el suyo */
    --corp-primary-soft:  #1e3a5f;
    --corp-primary-hover: var(--corp-primary);
    --corp-accent:        #38bdf8;
    --corp-accent-soft:   #0c2d40;
    --corp-border:        #334155;
    --corp-border-dark:   #475569;
    --corp-muted:         #94a3b8;
    --corp-muted-light:   #64748b;
    --corp-bg:            #0f172a;
    --corp-surface:       #1e293b;
    --corp-text:          #f1f5f9;
    --corp-text-2:        #cbd5e1;
    --corp-shadow:        0 1px 4px rgba(0,0,0,.5), 0 4px 12px rgba(0,0,0,.3);
    --corp-shadow-md:     0 4px 20px rgba(0,0,0,.5), 0 2px 8px rgba(0,0,0,.3);
}

/* ── Layout AdminLTE ──────────────────────────────────────────────── */
[data-theme="dark"] body,
[data-theme="dark"] .wrapper           { background-color: #0f172a !important; }
[data-theme="dark"] .content-wrapper   { background-color: #0f172a !important; color: #f1f5f9 !important; }

/* Navbar superior */
[data-theme="dark"] .main-header.navbar,
[data-theme="dark"] nav.main-header    {
    background-color: #1e293b !important;
    border-bottom: 1px solid #334155 !important;
    box-shadow: 0 1px 8px rgba(0,0,0,.4) !important;
}
[data-theme="dark"] .main-header .nav-link,
[data-theme="dark"] .main-header .navbar-nav .nav-link {
    color: #94a3b8 !important;
}
[data-theme="dark"] .main-header .nav-link:hover  { color: #f1f5f9 !important; }
[data-theme="dark"] .main-header .form-control     { background: #0f172a !important; border-color: #334155 !important; color: #cbd5e1 !important; }

/* Footer */
[data-theme="dark"] .main-footer {
    background-color: #1e293b !important;
    border-top: 1px solid #334155 !important;
    color: #64748b !important;
}
[data-theme="dark"] .main-footer a { color: #94a3b8 !important; }

/* ── Cards ────────────────────────────────────────────────────────── */
[data-theme="dark"] .card {
    background: #1e293b !important;
    border: 1px solid #334155 !important;
    color: #f1f5f9 !important;
    box-shadow: 0 1px 6px rgba(0,0,0,.4) !important;
}
[data-theme="dark"] .card-header {
    background: #1a2744 !important;
    border-bottom: 1px solid #334155 !important;
    color: #f1f5f9 !important;
}
[data-theme="dark"] .card-body  { background: #1e293b !important; }
[data-theme="dark"] .card-footer {
    background: #192236 !important;
    border-top: 1px solid #334155 !important;
    color: #94a3b8 !important;
}
[data-theme="dark"] .card-title { color: #f1f5f9 !important; }

/* ── Tablas ───────────────────────────────────────────────────────── */
[data-theme="dark"] .table                   { color: #e2e8f0 !important; background: transparent !important; }
[data-theme="dark"] .table th                { background: #192236 !important; color: #94a3b8 !important; border-color: #334155 !important; }
[data-theme="dark"] .table td                { border-color: #293548 !important; color: #e2e8f0 !important; }
[data-theme="dark"] .table tr:hover td       { background: rgba(255,255,255,.03) !important; }
[data-theme="dark"] .thead-light th          { background: #192236 !important; color: #94a3b8 !important; border-color: #334155 !important; }
[data-theme="dark"] .table-bordered          { border-color: #334155 !important; }
[data-theme="dark"] .table-striped tbody tr:nth-of-type(odd) td { background: rgba(255,255,255,.03) !important; }
[data-theme="dark"] .table-hover tbody tr:hover td              { background: rgba(255,255,255,.04) !important; }

/* Corp-table específico */
[data-theme="dark"] .corp-table thead th     { background: #192236 !important; color: #64748b !important; border-bottom: 2px solid #334155 !important; }
[data-theme="dark"] .corp-table tbody tr:hover td { background: rgba(255,255,255,.03) !important; }

/* ── Formularios ──────────────────────────────────────────────────── */
[data-theme="dark"] .form-control,
[data-theme="dark"] .custom-select         {
    background-color: #0f172a !important;
    border: 1px solid #475569 !important;
    color: #e2e8f0 !important;
}
[data-theme="dark"] .form-control:focus    { border-color: var(--corp-primary) !important; box-shadow: 0 0 0 3px rgba(0,180,216,.15) !important; }
[data-theme="dark"] .form-control::placeholder { color: #475569 !important; }
[data-theme="dark"] .input-group-text      { background: #1e293b !important; border-color: #475569 !important; color: #94a3b8 !important; }
[data-theme="dark"] .form-group label      { color: #cbd5e1 !important; }
[data-theme="dark"] select option          { background: #1e293b; color: #e2e8f0; }

/* ── Modales ──────────────────────────────────────────────────────── */
[data-theme="dark"] .modal-content  { background: #1e293b !important; border: 1px solid #334155 !important; color: #f1f5f9 !important; }
[data-theme="dark"] .modal-header   { background: #192236 !important; border-bottom: 1px solid #334155 !important; }
[data-theme="dark"] .modal-footer   { background: #192236 !important; border-top:    1px solid #334155 !important; }
[data-theme="dark"] .modal-title    { color: #f1f5f9 !important; }
[data-theme="dark"] .close          { color: #94a3b8 !important; text-shadow: none !important; }
[data-theme="dark"] .close:hover    { color: #f1f5f9 !important; }

/* ── Listas y nav ─────────────────────────────────────────────────── */
[data-theme="dark"] .list-group-item       { background: #1e293b !important; border-color: #334155 !important; color: #e2e8f0 !important; }
[data-theme="dark"] .list-group-item:hover { background: #243347 !important; }
[data-theme="dark"] .list-group-item.active { background: var(--corp-primary) !important; border-color: var(--corp-primary) !important; }
[data-theme="dark"] .nav-tabs              { border-bottom-color: #334155 !important; }
[data-theme="dark"] .nav-tabs .nav-link    { color: #94a3b8 !important; border-color: transparent !important; }
[data-theme="dark"] .nav-tabs .nav-link:hover { color: #f1f5f9 !important; border-color: #334155 #334155 transparent !important; }
[data-theme="dark"] .nav-tabs .nav-link.active { background: #1e293b !important; border-color: #334155 #334155 #1e293b !important; color: #f1f5f9 !important; }
[data-theme="dark"] .nav-pills .nav-link   { color: #94a3b8 !important; }
[data-theme="dark"] .nav-pills .nav-link.active { background: var(--corp-primary) !important; color: #fff !important; }

/* ── Dropdowns ────────────────────────────────────────────────────── */
[data-theme="dark"] .dropdown-menu        { background: #1e293b !important; border: 1px solid #334155 !important; box-shadow: 0 8px 24px rgba(0,0,0,.5) !important; }
[data-theme="dark"] .dropdown-item        { color: #cbd5e1 !important; }
[data-theme="dark"] .dropdown-item:hover,
[data-theme="dark"] .dropdown-item:focus  { background: #243347 !important; color: #f1f5f9 !important; }
[data-theme="dark"] .dropdown-divider     { border-top-color: #334155 !important; }
[data-theme="dark"] .dropdown-header      { color: #64748b !important; }

/* ── Paginación ───────────────────────────────────────────────────── */
[data-theme="dark"] .page-link            { background: #1e293b !important; border-color: #334155 !important; color: #94a3b8 !important; }
[data-theme="dark"] .page-link:hover      { background: #243347 !important; color: #f1f5f9 !important; }
[data-theme="dark"] .page-item.active .page-link  { background: var(--corp-primary) !important; border-color: var(--corp-primary) !important; color: #fff !important; }
[data-theme="dark"] .page-item.disabled .page-link { background: #192236 !important; color: #475569 !important; }

/* ── Badges ───────────────────────────────────────────────────────── */
[data-theme="dark"] .badge-light          { background: #334155 !important; color: #cbd5e1 !important; }
[data-theme="dark"] .badge-secondary      { background: #475569 !important; color: #f1f5f9 !important; }
[data-theme="dark"] .badge-dark           { background: #0f172a !important; color: #cbd5e1 !important; }

/* ── Alertas ──────────────────────────────────────────────────────── */
[data-theme="dark"] .alert-info           { background: #0c2233 !important; border-color: rgba(56,189,248,.25) !important; color: #7dd3fc !important; }
[data-theme="dark"] .alert-success        { background: #052e16 !important; border-color: rgba(34,197,94,.25)  !important; color: #86efac !important; }
[data-theme="dark"] .alert-danger         { background: #2d0a0a !important; border-color: rgba(248,113,113,.25) !important; color: #fca5a5 !important; }
[data-theme="dark"] .alert-warning        { background: #271a04 !important; border-color: rgba(251,191,36,.25) !important; color: #fde68a !important; }
[data-theme="dark"] .alert-dismissible .close { color: inherit !important; }

/* ── Utilidades de fondo ──────────────────────────────────────────── */
[data-theme="dark"] .bg-white             { background-color: #1e293b !important; }
[data-theme="dark"] .bg-light             { background-color: #192236 !important; color: #e2e8f0 !important; }
[data-theme="dark"] .bg-secondary         { background-color: #334155 !important; }
[data-theme="dark"] .bg-dark              { background-color: #0f172a !important; }

/* ── Texto ────────────────────────────────────────────────────────── */
[data-theme="dark"] .text-dark            { color: #e2e8f0 !important; }
[data-theme="dark"] .text-muted           { color: #64748b !important; }
[data-theme="dark"] .text-secondary       { color: #94a3b8 !important; }
[data-theme="dark"] .text-body            { color: #e2e8f0 !important; }
[data-theme="dark"] h1,[data-theme="dark"] h2,[data-theme="dark"] h3,
[data-theme="dark"] h4,[data-theme="dark"] h5,[data-theme="dark"] h6 { color: #f1f5f9 !important; }
[data-theme="dark"] p                     { color: #cbd5e1; }

/* ── Bordes ───────────────────────────────────────────────────────── */
[data-theme="dark"] .border,
[data-theme="dark"] .border-top,
[data-theme="dark"] .border-bottom,
[data-theme="dark"] .border-left,
[data-theme="dark"] .border-right         { border-color: #334155 !important; }
[data-theme="dark"] hr                    { border-top-color: #334155 !important; }

/* ── Código ───────────────────────────────────────────────────────── */
[data-theme="dark"] code                  { background: #0f172a !important; color: #7dd3fc !important; border: 1px solid #334155 !important; }
[data-theme="dark"] pre                   { background: #0f172a !important; color: #e2e8f0 !important; border: 1px solid #334155 !important; }

/* ── Breadcrumb ───────────────────────────────────────────────────── */
[data-theme="dark"] .breadcrumb           { background: transparent !important; }
[data-theme="dark"] .breadcrumb-item      { color: #94a3b8 !important; }
[data-theme="dark"] .breadcrumb-item a    { color: #64748b !important; }
[data-theme="dark"] .breadcrumb-item.active { color: #f1f5f9 !important; }
[data-theme="dark"] .breadcrumb-item + .breadcrumb-item::before { color: #475569 !important; }

/* ── Select2 ──────────────────────────────────────────────────────── */
[data-theme="dark"] .select2-container--default .select2-selection--single,
[data-theme="dark"] .select2-container--default .select2-selection--multiple {
    background: #0f172a !important; border-color: #475569 !important; color: #e2e8f0 !important;
}
[data-theme="dark"] .select2-selection__rendered { color: #e2e8f0 !important; }
[data-theme="dark"] .select2-selection__arrow b  { border-top-color: #94a3b8 !important; }
[data-theme="dark"] .select2-dropdown            { background: #1e293b !important; border-color: #334155 !important; }
[data-theme="dark"] .select2-results__option     { color: #cbd5e1 !important; }
[data-theme="dark"] .select2-results__option--highlighted { background: var(--corp-primary) !important; color: #fff !important; }
[data-theme="dark"] .select2-search--dropdown .select2-search__field { background: #0f172a !important; border-color: #334155 !important; color: #e2e8f0 !important; }

/* ── Scrollbar suave ──────────────────────────────────────────────── */
[data-theme="dark"] ::-webkit-scrollbar              { width: 7px; height: 7px; }
[data-theme="dark"] ::-webkit-scrollbar-track        { background: #0f172a; }
[data-theme="dark"] ::-webkit-scrollbar-thumb        { background: #334155; border-radius: 4px; }
[data-theme="dark"] ::-webkit-scrollbar-thumb:hover  { background: #475569; }

/* ── Skeleton loader ──────────────────────────────────────────────── */
@keyframes ax-shimmer {
    0%   { background-position: -600px 0; }
    100% { background-position:  600px 0; }
}
.ax-skeleton-row td {
    padding: 10px 12px !important;
}
.ax-skeleton-cell {
    height: 14px;
    border-radius: 4px;
    background: linear-gradient(90deg, var(--corp-border) 25%, var(--corp-bg) 50%, var(--corp-border) 75%);
    background-size: 1200px 100%;
    animation: ax-shimmer 1.4s infinite linear;
    display: inline-block;
    width: 100%;
}
[data-theme="dark"] .ax-skeleton-cell {
    background: linear-gradient(90deg, #334155 25%, #1e293b 50%, #334155 75%);
    background-size: 1200px 100%;
}
.ax-table-loading { opacity: 0; pointer-events: none; transition: opacity .15s; }
</style>
<script>
/* ── AXVOS Corp Theme Engine (runs before paint) ──────────────── */
(function () {
    var th   = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
    var root = document.documentElement;

    /* ── Helpers para derivar colores del hex primario ── */
    function _rgba(hex, a) {
        var h = (hex||'').replace('#','');
        var r = parseInt(h.substr(0,2),16)||0;
        var g = parseInt(h.substr(2,2),16)||0;
        var b = parseInt(h.substr(4,2),16)||0;
        return 'rgba('+r+','+g+','+b+','+a+')';
    }
    function _darken(hex, amt) {
        var h = (hex||'').replace('#','');
        var r = Math.max(0, Math.min(255, parseInt(h.substr(0,2),16) + amt));
        var g = Math.max(0, Math.min(255, parseInt(h.substr(2,2),16) + amt));
        var b = Math.max(0, Math.min(255, parseInt(h.substr(4,2),16) + amt));
        return '#' + [r,g,b].map(function(x){return x.toString(16).padStart(2,'0');}).join('');
    }
    /* Aplica el color primario a AMBOS sistemas de diseño (_corp-styles y hub-css) */
    function _applyPrimary(hex) {
        root.style.setProperty('--corp-primary',       hex);
        root.style.setProperty('--corp-primary-hover', _darken(hex, -20));
        root.style.setProperty('--ax-p',               hex);
        root.style.setProperty('--ax-p-dark',          _darken(hex, -20));
        root.style.setProperty('--ax-p-bg',            _rgba(hex, 0.08));
        root.style.setProperty('--ax-p-glow',          _rgba(hex, 0.16));
        root.style.setProperty('--ax-p-border',        _rgba(hex, 0.25));
    }

    if (th.dark)    root.setAttribute('data-theme', 'dark');
    if (th.primary) _applyPrimary(th.primary);

    if (!window.axSetDark) window.axSetDark = function (val) {
        var t = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
        t.dark = !!val;
        localStorage.setItem('axvos_theme', JSON.stringify(t));
        root.setAttribute('data-theme', t.dark ? 'dark' : '');
    };
    if (!window.axToggleDark) window.axToggleDark = function () {
        var t = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
        window.axSetDark(!t.dark);
        return !t.dark;
    };
    if (!window.axSetPrimary) window.axSetPrimary = function (hex) {
        var t = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
        t.primary = hex;
        localStorage.setItem('axvos_theme', JSON.stringify(t));
        _applyPrimary(hex);
    };
    if (!window.axResetTheme) window.axResetTheme = function () {
        localStorage.removeItem('axvos_theme');
        localStorage.removeItem('axvos_modules');
        root.removeAttribute('data-theme');
        ['--corp-primary','--corp-primary-hover','--ax-p','--ax-p-dark','--ax-p-bg','--ax-p-glow','--ax-p-border']
            .forEach(function (p) { root.style.removeProperty(p); });
    };
    if (!window.axApplyModuleColor) window.axApplyModuleColor = function (key, hex) {
        var mods = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
        if (!mods.colors) mods.colors = {};
        if (hex) mods.colors[key] = hex; else delete mods.colors[key];
        localStorage.setItem('axvos_modules', JSON.stringify(mods));
    };
    if (!window.axSetModuleMode) window.axSetModuleMode = function (mode) {
        var mods = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
        mods.mode = mode;
        localStorage.setItem('axvos_modules', JSON.stringify(mods));
        if (mode === 'unified') {
            var th2 = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
            if (window.axSetPrimary) window.axSetPrimary(th2.primary || '#0f4c81');
        }
    };
})();
</script>
