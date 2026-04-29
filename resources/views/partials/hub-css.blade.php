<style>
/* ════════════════════════════════════════════════════════════════════
   AXVOS INVENTORY — Design System v3
   Color primario: Cyan #00b4d8 · Navy #0d1b2a
   Theming via CSS custom properties (cambiable con JS + localStorage)
   ════════════════════════════════════════════════════════════════════ */

/* ── 0. CSS Variables (tema base) ──────────────────────────────── */
:root {
    /* Primario — AXVOS Cyan por defecto */
    --ax-p:          #00b4d8;
    --ax-p-dark:     #0086a0;
    --ax-p-bg:       rgba(0, 180, 216, 0.08);
    --ax-p-glow:     rgba(0, 180, 216, 0.16);
    --ax-p-border:   rgba(0, 180, 216, 0.25);

    /* Superficie */
    --ax-bg:         #f1f5f9;
    --ax-surface:    #ffffff;
    --ax-surface-2:  #f8fafc;
    --ax-border:     #e5e7eb;
    --ax-border-2:   #d1d5db;

    /* Texto */
    --ax-text:       #1e293b;
    --ax-text-2:     #64748b;
    --ax-text-3:     #94a3b8;

    /* Semánticos */
    --ax-danger:     #dc2626;
    --ax-danger-bg:  rgba(220, 38, 38, 0.08);
    --ax-warn:       #d97706;
    --ax-warn-bg:    rgba(217, 119, 6, 0.08);
    --ax-success:    #16a34a;
    --ax-success-bg: rgba(22, 163, 74, 0.08);

    /* Radios y sombras */
    --ax-r:          12px;
    --ax-r-sm:       8px;
    --ax-r-xs:       6px;
    --ax-shadow:     0 1px 4px rgba(0,0,0,.06), 0 0 0 1px rgba(0,0,0,.03);
    --ax-shadow-md:  0 4px 20px rgba(0,0,0,.08);
    --ax-shadow-p:   0 6px 24px var(--ax-p-glow);
    --ax-t:          .17s ease;
}

/* ── 0b. Modo oscuro ────────────────────────────────────────────── */
[data-theme="dark"] {
    --ax-bg:        #0b1520;
    --ax-surface:   #152032;
    --ax-surface-2: #1a2840;
    --ax-border:    #243448;
    --ax-border-2:  #2d4060;
    --ax-text:      #e2e8f0;
    --ax-text-2:    #94a3b8;
    --ax-text-3:    #64748b;
    --ax-shadow:    0 1px 4px rgba(0,0,0,.35), 0 0 0 1px rgba(0,0,0,.2);
    --ax-shadow-md: 0 4px 20px rgba(0,0,0,.4);
}

[data-theme="dark"] .card,
[data-theme="dark"] .content-wrapper,
[data-theme="dark"] .modal-content {
    background: var(--ax-surface) !important;
    border-color: var(--ax-border) !important;
    color: var(--ax-text) !important;
}

[data-theme="dark"] .card-header {
    background: var(--ax-surface-2) !important;
    border-color: var(--ax-border) !important;
}

[data-theme="dark"] .table {
    color: var(--ax-text) !important;
}

[data-theme="dark"] .table thead th,
[data-theme="dark"] .table td {
    border-color: var(--ax-border) !important;
}

[data-theme="dark"] .table-hover tbody tr:hover {
    background: var(--ax-surface-2) !important;
}

[data-theme="dark"] .text-muted { color: var(--ax-text-2) !important; }
[data-theme="dark"] .breadcrumb { background: transparent !important; }
[data-theme="dark"] .breadcrumb-item a { color: var(--ax-p) !important; }

/* ══════════════════════════════════════════════════════════════════
   NIVEL 1 — Tarjetas de sección (admin/hub.blade.php)
   ══════════════════════════════════════════════════════════════════ */

.admin-section-card {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 24px 26px;
    background: var(--ax-surface);
    border: 1px solid var(--ax-border);
    border-left: 4px solid var(--ax-p);
    border-radius: var(--ax-r);
    text-decoration: none !important;
    color: var(--ax-text) !important;
    box-shadow: var(--ax-shadow);
    transition: transform var(--ax-t), box-shadow var(--ax-t), border-left-color var(--ax-t);
    position: relative;
    overflow: hidden;
    width: 100%;
}

.admin-section-card::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(120deg, var(--ax-p-bg) 0%, transparent 55%);
    opacity: 0;
    transition: opacity var(--ax-t);
    pointer-events: none;
}

.admin-section-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--ax-shadow-p);
    border-left-color: var(--ax-p-dark);
    color: var(--ax-text) !important;
}

.admin-section-card:hover::before { opacity: 1; }

/* Icono sección */
.asc-icon {
    width: 56px; height: 56px;
    border-radius: var(--ax-r-sm);
    background: var(--ax-p-bg);
    border: 1.5px solid var(--ax-p-border);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    font-size: 1.45rem;
    color: var(--ax-p);
    transition: background var(--ax-t), border-color var(--ax-t);
}

.admin-section-card:hover .asc-icon {
    background: rgba(0,180,216,.14);
    border-color: rgba(0,180,216,.4);
}

/* Textos sección */
.asc-title    { font-size: 1rem; font-weight: 700; color: var(--ax-text); margin: 0 0 3px; line-height: 1.2; }
.asc-subtitle { font-size: .79rem; color: var(--ax-text-2); margin: 0 0 7px; line-height: 1.4; }
.asc-modules  { font-size: .67rem; color: var(--ax-p); font-weight: 600; letter-spacing: .03em; text-transform: uppercase; }

/* Flecha */
.asc-arrow {
    margin-left: auto;
    color: var(--ax-text-3);
    font-size: .85rem;
    flex-shrink: 0;
    transition: color var(--ax-t), transform var(--ax-t);
}

.admin-section-card:hover .asc-arrow { color: var(--ax-p); transform: translateX(4px); }

/* ══════════════════════════════════════════════════════════════════
   NIVEL 2 — Tarjetas de módulo (admin/sections/*.blade.php)
   ══════════════════════════════════════════════════════════════════ */

.admin-module-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 18px;
    background: var(--ax-surface);
    border: 1px solid var(--ax-border);
    border-radius: 10px;
    text-decoration: none !important;
    color: var(--ax-text) !important;
    box-shadow: var(--ax-shadow);
    transition: transform var(--ax-t), box-shadow var(--ax-t), border-color var(--ax-t);
    width: 100%;
}

.admin-module-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--ax-shadow-p);
    border-color: var(--ax-p-border);
    color: var(--ax-text) !important;
}

/* Icono módulo */
.amc-icon {
    width: 42px; height: 42px;
    border-radius: 9px;
    background: var(--ax-p-bg);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    font-size: 1.05rem;
    color: var(--ax-p);
    transition: background var(--ax-t);
}

.admin-module-card:hover .amc-icon { background: rgba(0,180,216,.14); }

.amc-title  { font-size: .88rem; font-weight: 700; color: var(--ax-text); margin: 0 0 2px; }
.amc-desc   { font-size: .73rem; color: var(--ax-text-2); margin: 0; line-height: 1.35; }

.amc-arrow {
    margin-left: auto;
    color: var(--ax-text-3);
    font-size: .78rem;
    flex-shrink: 0;
    transition: color var(--ax-t), transform var(--ax-t);
}
.admin-module-card:hover .amc-arrow { color: var(--ax-p); transform: translateX(3px); }

/* ══════════════════════════════════════════════════════════════════
   NIVEL 2 CABECERA — Header de sección con back-link
   ══════════════════════════════════════════════════════════════════ */

.admin-section-header {
    padding: 18px 22px;
    background: var(--ax-surface);
    border: 1px solid var(--ax-border);
    border-left: 4px solid var(--ax-p);
    border-radius: var(--ax-r);
    box-shadow: var(--ax-shadow);
}

.admin-back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: .77rem;
    font-weight: 600;
    color: var(--ax-p) !important;
    text-decoration: none !important;
    letter-spacing: .02em;
    transition: gap var(--ax-t);
}
.admin-back-link:hover { gap: 9px; }
.admin-back-link i { font-size: .7rem; transition: transform var(--ax-t); }
.admin-back-link:hover i { transform: translateX(-2px); }

.admin-section-title { font-size: 1.06rem; font-weight: 700; color: var(--ax-text); margin: 0; }
.admin-section-meta  { font-size: .77rem; color: var(--ax-text-2); margin: 2px 0 0; }

/* ══════════════════════════════════════════════════════════════════
   NIVEL 3 — Cabecera de módulo hub
   Usa exactamente el mismo CSS que admin-section-header.
   Se diferencia de los botones admin-section-card por:
     · No tiene :hover (cursor default, sin elevación)
     · Lleva .hub-module-tag en la derecha (badge TI / OTROS / BAJA)
     · No tiene .asc-arrow
   ══════════════════════════════════════════════════════════════════ */

/* Badge de módulo (esquina derecha del header) */
.hub-module-tag {
    flex-shrink: 0;
    padding: 3px 11px;
    border-radius: 20px;
    font-size: .63rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .06em;
    border: 1.5px solid;
}

.hub-tag-ti {
    color: #1d4ed8;
    background: rgba(29,78,216,.06);
    border-color: rgba(29,78,216,.2);
}
.hub-tag-otros {
    color: #d97706;
    background: rgba(217,119,6,.06);
    border-color: rgba(217,119,6,.2);
}
.hub-tag-baja {
    color: var(--ax-danger);
    background: var(--ax-danger-bg);
    border-color: rgba(220,38,38,.25);
}

/* ══════════════════════════════════════════════════════════════════
   NIVEL 3 — Etiqueta de grupo dentro del hub (hub-section-title)
   ══════════════════════════════════════════════════════════════════ */

.hub-section-title {
    font-size: .67rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .08em;
    color: var(--ax-text-3);
    margin-bottom: 12px;
    padding-bottom: 7px;
    border-bottom: 1.5px solid var(--ax-border);
    display: flex;
    align-items: center;
    gap: 5px;
}

.hub-section-title i { color: var(--ax-p); font-size: .7rem; }

/* Card que envuelve cada grupo de botones */
.hub-section-card {
    background: var(--ax-surface);
    border: 1px solid var(--ax-border);
    border-radius: var(--ax-r);
    box-shadow: var(--ax-shadow);
    padding: 18px 20px;
    margin-bottom: 1rem;
}

/* ══════════════════════════════════════════════════════════════════
   NIVEL 3 — Botones de acción del hub (hub-btn)
   Reemplaza los gradientes de colores por tarjetas limpias AXVOS
   ══════════════════════════════════════════════════════════════════ */

.hub-btn {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px 16px;
    background: var(--ax-surface);
    border: 1px solid var(--ax-border);
    border-left: 3px solid var(--ax-p);
    border-radius: var(--ax-r-sm);
    text-decoration: none !important;
    color: var(--ax-text) !important;
    box-shadow: var(--ax-shadow);
    transition: transform var(--ax-t), box-shadow var(--ax-t),
                background var(--ax-t), border-left-color var(--ax-t);
    width: 100%;
    position: relative;
    overflow: hidden;
    cursor: pointer;
}

/* Línea superior sutil — señal visual de "botón accionable" */
.hub-btn::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 2px;
    background: linear-gradient(90deg, var(--ax-p) 0%, transparent 70%);
    opacity: 0;
    transition: opacity var(--ax-t);
    pointer-events: none;
}

/* Chevron derecho */
.hub-btn::after {
    content: '\f054';
    font-family: 'Font Awesome 5 Free';
    font-weight: 900;
    font-size: .7rem;
    color: var(--ax-text-3);
    margin-left: auto;
    flex-shrink: 0;
    transition: color var(--ax-t), transform var(--ax-t);
}

.hub-btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--ax-shadow-p);
    background: var(--ax-p-bg);
    border-left-color: var(--ax-p-dark);
    color: var(--ax-text) !important;
}
.hub-btn:hover::before { opacity: 1; }
.hub-btn:hover::after  { color: var(--ax-p); transform: translateX(3px); }

/* Variante peligro */
.hub-btn.hub-danger {
    border-left-color: var(--ax-danger);
}
.hub-btn.hub-danger::before {
    background: linear-gradient(90deg, var(--ax-danger) 0%, transparent 70%);
}
.hub-btn.hub-danger:hover {
    background: var(--ax-danger-bg);
    border-left-color: #b91c1c;
    box-shadow: 0 6px 24px rgba(220,38,38,.12);
}
.hub-btn.hub-danger:hover::after { color: var(--ax-danger); }
.hub-btn.hub-danger .hub-btn-icon { color: var(--ax-danger); background: var(--ax-danger-bg); }

/* Variante exportar */
.hub-btn.hub-export {
    border-left-color: var(--ax-success);
}
.hub-btn.hub-export::before {
    background: linear-gradient(90deg, var(--ax-success) 0%, transparent 70%);
}
.hub-btn.hub-export:hover {
    background: var(--ax-success-bg);
    border-left-color: #15803d;
    box-shadow: 0 6px 24px rgba(22,163,74,.12);
}
.hub-btn.hub-export:hover::after { color: var(--ax-success); }
.hub-btn.hub-export .hub-btn-icon { color: var(--ax-success); background: var(--ax-success-bg); }

/* Ícono del botón */
.hub-btn-icon {
    width: 40px; height: 40px;
    border-radius: 9px;
    background: var(--ax-p-bg);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    font-size: 1.05rem;
    color: var(--ax-p);
    transition: background var(--ax-t), transform var(--ax-t);
}
.hub-btn:hover .hub-btn-icon {
    background: var(--ax-p-glow);
    transform: scale(1.05);
}

/* Texto del botón */
.hub-btn-text {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.hub-btn-text strong {
    font-size: .85rem;
    font-weight: 700;
    color: var(--ax-text);
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.hub-btn-text small {
    font-size: .7rem;
    color: var(--ax-text-2);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* ══════════════════════════════════════════════════════════════════
   BOTONES DE ACCIÓN (tables, forms) — ax-btn-*
   Reemplaza el look genérico de Bootstrap con estilo AXVOS
   ══════════════════════════════════════════════════════════════════ */

/* Botón primario AXVOS */
.ax-btn, .btn.ax-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 13px;
    border-radius: 20px;
    font-size: .78rem;
    font-weight: 600;
    border: 1.5px solid transparent;
    cursor: pointer;
    transition: all var(--ax-t);
    text-decoration: none !important;
    white-space: nowrap;
    line-height: 1.5;
}

/* Devolver / Return */
.ax-btn-return {
    background: #fff;
    color: var(--ax-warn) !important;
    border-color: var(--ax-warn);
}
.ax-btn-return:hover {
    background: var(--ax-warn);
    color: #fff !important;
    box-shadow: 0 3px 10px rgba(217,119,6,.22);
    transform: translateY(-1px);
}

/* Ver detalle */
.ax-btn-view {
    background: #fff;
    color: var(--ax-p) !important;
    border-color: var(--ax-p);
}
.ax-btn-view:hover {
    background: var(--ax-p);
    color: #fff !important;
    box-shadow: 0 3px 10px var(--ax-p-glow);
    transform: translateY(-1px);
}

/* Peligro */
.ax-btn-danger {
    background: #fff;
    color: var(--ax-danger) !important;
    border-color: var(--ax-danger);
}
.ax-btn-danger:hover {
    background: var(--ax-danger);
    color: #fff !important;
    box-shadow: 0 3px 10px rgba(220,38,38,.22);
    transform: translateY(-1px);
}

/* Éxito / Asignar */
.ax-btn-success {
    background: #fff;
    color: var(--ax-success) !important;
    border-color: var(--ax-success);
}
.ax-btn-success:hover {
    background: var(--ax-success);
    color: #fff !important;
    box-shadow: 0 3px 10px rgba(22,163,74,.22);
    transform: translateY(-1px);
}

/* Neutro / Ghost */
.ax-btn-ghost {
    background: var(--ax-surface-2);
    color: var(--ax-text-2) !important;
    border-color: var(--ax-border);
}
.ax-btn-ghost:hover {
    background: var(--ax-border);
    color: var(--ax-text) !important;
    transform: translateY(-1px);
}

/* ══════════════════════════════════════════════════════════════════
   PANEL PERSONALIZACIÓN (drawer lateral derecho)
   ══════════════════════════════════════════════════════════════════ */

/* Botón flotante "Personalizar" */
.ax-customize-btn {
    position: fixed;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    z-index: 1040;
    background: var(--ax-p);
    color: #fff !important;
    border: none;
    border-radius: 10px 0 0 10px;
    padding: 12px 10px;
    cursor: pointer;
    box-shadow: -3px 0 16px var(--ax-p-glow);
    font-size: .7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
    writing-mode: vertical-rl;
    text-orientation: mixed;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: background var(--ax-t), box-shadow var(--ax-t);
    text-decoration: none;
}
.ax-customize-btn:hover { background: var(--ax-p-dark); color: #fff !important; }
.ax-customize-btn i { writing-mode: horizontal-tb; font-size: .85rem; }

/* Overlay */
.ax-drawer-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(13,27,42,.4);
    z-index: 1045;
    backdrop-filter: blur(2px);
}
.ax-drawer-overlay.open { display: block; }

/* Drawer */
.ax-drawer {
    position: fixed;
    right: -360px;
    top: 0;
    bottom: 0;
    width: 320px;
    background: var(--ax-surface);
    border-left: 1px solid var(--ax-border);
    z-index: 1050;
    box-shadow: -8px 0 40px rgba(0,0,0,.15);
    transition: right .25s cubic-bezier(.4,0,.2,1);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.ax-drawer.open { right: 0; }

.ax-drawer-header {
    padding: 18px 20px 14px;
    border-bottom: 1px solid var(--ax-border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-shrink: 0;
}
.ax-drawer-header h6 {
    font-size: .88rem;
    font-weight: 700;
    color: var(--ax-text);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}
.ax-drawer-header h6 i { color: var(--ax-p); }
.ax-drawer-close {
    background: none;
    border: none;
    color: var(--ax-text-3);
    font-size: 1.1rem;
    cursor: pointer;
    padding: 4px;
    border-radius: 6px;
    transition: color var(--ax-t), background var(--ax-t);
    line-height: 1;
}
.ax-drawer-close:hover { color: var(--ax-text); background: var(--ax-surface-2); }

/* Tabs */
.ax-drawer-tabs {
    display: flex;
    border-bottom: 1px solid var(--ax-border);
    flex-shrink: 0;
}
.ax-drawer-tab {
    flex: 1;
    padding: 10px;
    text-align: center;
    font-size: .73rem;
    font-weight: 600;
    color: var(--ax-text-2);
    border: none;
    background: none;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    transition: color var(--ax-t), border-color var(--ax-t);
}
.ax-drawer-tab.active { color: var(--ax-p); border-bottom-color: var(--ax-p); }

.ax-drawer-body {
    flex: 1;
    overflow-y: auto;
    padding: 18px 18px;
}
.ax-drawer-body::-webkit-scrollbar { width: 4px; }
.ax-drawer-body::-webkit-scrollbar-thumb { background: var(--ax-border-2); border-radius: 4px; }

/* Sección dentro del drawer */
.ax-panel-section { margin-bottom: 20px; }
.ax-panel-label {
    font-size: .66rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .07em;
    color: var(--ax-text-3);
    margin-bottom: 10px;
}

/* Color swatches */
.ax-color-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 6px;
}
.ax-swatch {
    width: 30px; height: 30px;
    border-radius: 50%;
    border: 2.5px solid transparent;
    cursor: pointer;
    transition: transform var(--ax-t), border-color var(--ax-t);
    box-shadow: 0 1px 4px rgba(0,0,0,.15);
}
.ax-swatch:hover { transform: scale(1.15); }
.ax-swatch.active { border-color: var(--ax-text); transform: scale(1.1); }

/* Modo claro/oscuro toggle */
.ax-mode-btns { display: flex; gap: 6px; }
.ax-mode-btn {
    flex: 1;
    padding: 8px;
    border-radius: var(--ax-r-xs);
    border: 1.5px solid var(--ax-border);
    background: var(--ax-surface-2);
    font-size: .73rem;
    font-weight: 600;
    color: var(--ax-text-2);
    cursor: pointer;
    transition: all var(--ax-t);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
}
.ax-mode-btn.active {
    background: var(--ax-p-bg);
    border-color: var(--ax-p);
    color: var(--ax-p);
}

/* Widget toggles */
.ax-widget-toggle {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid var(--ax-border);
    font-size: .78rem;
    color: var(--ax-text);
}
.ax-widget-toggle:last-child { border-bottom: none; }

/* ── Switch toggle ── */
.ax-switch { position: relative; width: 34px; height: 18px; }
.ax-switch input { opacity: 0; width: 0; height: 0; }
.ax-switch-slider {
    position: absolute;
    inset: 0;
    background: var(--ax-border-2);
    border-radius: 18px;
    cursor: pointer;
    transition: background var(--ax-t);
}
.ax-switch-slider::before {
    content: '';
    position: absolute;
    width: 12px; height: 12px;
    left: 3px; top: 3px;
    background: #fff;
    border-radius: 50%;
    transition: transform var(--ax-t);
    box-shadow: 0 1px 3px rgba(0,0,0,.2);
}
.ax-switch input:checked + .ax-switch-slider { background: var(--ax-p); }
.ax-switch input:checked + .ax-switch-slider::before { transform: translateX(16px); }

/* ══════════════════════════════════════════════════════════════════
   MISC — Label de grupo legacy
   ══════════════════════════════════════════════════════════════════ */

.admin-group-label {
    font-size: .67rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .08em;
    color: var(--ax-text-3);
    margin-bottom: 10px;
    padding-bottom: 6px;
    border-bottom: 1.5px solid var(--ax-border);
}

/* ══════════════════════════════════════════════════════════════════
   TEMA ENGINE — aplica CSS vars + guarda en localStorage
   (se inyecta una sola vez en el <head> via include parcial)
   ══════════════════════════════════════════════════════════════════ */
</style>
<script>
(function axThemeInit() {
    const root = document.documentElement;

    /* ── Helpers ────────────────────────────────────────────────── */
    function hexToRgba(hex, a) {
        const r = parseInt(hex.slice(1,3),16);
        const g = parseInt(hex.slice(3,5),16);
        const b = parseInt(hex.slice(5,7),16);
        return 'rgba('+r+','+g+','+b+','+a+')';
    }
    function lightenDarken(hex, amount) {
        let r = Math.max(0,Math.min(255, parseInt(hex.slice(1,3),16)+amount));
        let g = Math.max(0,Math.min(255, parseInt(hex.slice(3,5),16)+amount));
        let b = Math.max(0,Math.min(255, parseInt(hex.slice(5,7),16)+amount));
        return '#'+[r,g,b].map(function(x){return x.toString(16).padStart(2,'0');}).join('');
    }

    /* ── Aplica un color primario al :root ──────────────────────── */
    function applyPrimary(hex) {
        root.style.setProperty('--ax-p',        hex);
        root.style.setProperty('--ax-p-dark',   lightenDarken(hex, -20));
        root.style.setProperty('--ax-p-bg',     hexToRgba(hex, 0.08));
        root.style.setProperty('--ax-p-glow',   hexToRgba(hex, 0.16));
        root.style.setProperty('--ax-p-border', hexToRgba(hex, 0.25));
    }

    /* ── 1. Tema global ─────────────────────────────────────────── */
    var stored = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
    if (stored.primary) { applyPrimary(stored.primary); }
    if (stored.dark)    { root.setAttribute('data-theme', 'dark'); }

    /* ── 2. Color por módulo (override si modo = 'custom') ──────── */
    (function applyModuleColor() {
        var mods = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
        if (mods.mode !== 'custom' || !mods.colors) return;

        var path = window.location.pathname;

        // Mapa: clave → prefijos de ruta (orden importa: más específico primero)
        var MAP = [
            ['otro-disposals',  ['/assets/disposals']],
            ['otro-loans',      ['/assets/loans']],
            ['otro-assignments',['/assets/assignments']],
            ['otro-assets',     ['/assets', '/otro']],
            ['ti-disposals',    ['/tech/disposals']],
            ['ti-loans',        ['/tech/loans']],
            ['ti-assignments',  ['/tech/assignments']],
            ['ti-assets',       ['/tech/assets', '/tech']],
            ['axi',             ['/ai']],
            ['admin',           ['/admin']],
        ];

        for (var i = 0; i < MAP.length; i++) {
            var key    = MAP[i][0];
            var paths  = MAP[i][1];
            var color  = mods.colors[key];
            if (!color) continue;
            for (var j = 0; j < paths.length; j++) {
                if (path.startsWith(paths[j])) {
                    applyPrimary(color);
                    return;
                }
            }
        }
    })();

    /* ── 3. API global axApplyTheme() ───────────────────────────── */
    window.axApplyTheme = function(opts) {
        var current = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
        var merged  = Object.assign(current, opts);
        localStorage.setItem('axvos_theme', JSON.stringify(merged));
        if (opts.primary !== undefined) { applyPrimary(opts.primary); }
        if (opts.dark    !== undefined) {
            opts.dark ? root.setAttribute('data-theme','dark')
                      : root.removeAttribute('data-theme');
        }
    };

    /* ── 4. API global axApplyModuleColor() — llamada desde drawer ─ */
    window.axApplyModuleColor = function(key, hex) {
        var mods = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
        if (!mods.colors) mods.colors = {};
        if (hex) mods.colors[key] = hex;
        else     delete mods.colors[key];
        localStorage.setItem('axvos_modules', JSON.stringify(mods));
    };

    /* ── 5. API global axSetModuleMode() — 'unified' | 'custom' ─── */
    window.axSetModuleMode = function(mode) {
        var mods = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
        mods.mode = mode;
        localStorage.setItem('axvos_modules', JSON.stringify(mods));
        // Si cambiamos a unificado, volvemos al color global
        if (mode === 'unified') {
            var th = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
            applyPrimary(th.primary || '#00b4d8');
        }
    };
})();
</script>
