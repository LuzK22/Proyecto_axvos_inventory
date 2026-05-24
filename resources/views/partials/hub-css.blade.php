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
   MODULE COLORS — override --ax-p per module
   Apply class to .admin-section-header or any wrapper.
   All children using var(--ax-p) auto-inherit the module color.
   ══════════════════════════════════════════════════════════════════ */

/* Tecnología TI */
.mod-ti {
    --ax-p:#1d4ed8; --ax-p-dark:#1e40af;
    --ax-p-bg:rgba(29,78,216,.08); --ax-p-border:rgba(29,78,216,.2); --ax-p-glow:rgba(29,78,216,.16);
}
/* Otros Activos */
.mod-otro {
    --ax-p:#d97706; --ax-p-dark:#b45309;
    --ax-p-bg:rgba(217,119,6,.08); --ax-p-border:rgba(217,119,6,.2); --ax-p-glow:rgba(217,119,6,.16);
}
/* Préstamos */
.mod-loan {
    --ax-p:#0891b2; --ax-p-dark:#0e7490;
    --ax-p-bg:rgba(8,145,178,.08); --ax-p-border:rgba(8,145,178,.2); --ax-p-glow:rgba(8,145,178,.16);
}
/* Asignaciones TI */
.mod-assign-ti {
    --ax-p:#16a34a; --ax-p-dark:#15803d;
    --ax-p-bg:rgba(22,163,74,.08); --ax-p-border:rgba(22,163,74,.2); --ax-p-glow:rgba(22,163,74,.16);
}
/* Asignaciones Otros */
.mod-assign-otro {
    --ax-p:#7c3aed; --ax-p-dark:#6d28d9;
    --ax-p-bg:rgba(124,58,237,.08); --ax-p-border:rgba(124,58,237,.2); --ax-p-glow:rgba(124,58,237,.16);
}
/* Bajas / Disposals */
.mod-disposal {
    --ax-p:#dc2626; --ax-p-dark:#b91c1c;
    --ax-p-bg:rgba(220,38,38,.08); --ax-p-border:rgba(220,38,38,.2); --ax-p-glow:rgba(220,38,38,.16);
}
/* Licencias */
.mod-license {
    --ax-p:#9333ea; --ax-p-dark:#7e22ce;
    --ax-p-bg:rgba(147,51,234,.08); --ax-p-border:rgba(147,51,234,.2); --ax-p-glow:rgba(147,51,234,.16);
}
/* Reportes */
.mod-reports {
    --ax-p:#059669; --ax-p-dark:#047857;
    --ax-p-bg:rgba(5,150,105,.08); --ax-p-border:rgba(5,150,105,.2); --ax-p-glow:rgba(5,150,105,.16);
}
/* Documentos / Actas */
.mod-docs {
    --ax-p:#4338ca; --ax-p-dark:#3730a3;
    --ax-p-bg:rgba(67,56,202,.08); --ax-p-border:rgba(67,56,202,.2); --ax-p-glow:rgba(67,56,202,.16);
}
/* Auditoría */
.mod-audit {
    --ax-p:#b45309; --ax-p-dark:#92400e;
    --ax-p-bg:rgba(180,83,9,.08); --ax-p-border:rgba(180,83,9,.2); --ax-p-glow:rgba(180,83,9,.16);
}
/* Colaboradores */
.mod-collab {
    --ax-p:#0f4c81; --ax-p-dark:#0d3f6d;
    --ax-p-bg:rgba(15,76,129,.08); --ax-p-border:rgba(15,76,129,.2); --ax-p-glow:rgba(15,76,129,.16);
}
/* Usuarios */
.mod-users {
    --ax-p:#374151; --ax-p-dark:#1f2937;
    --ax-p-bg:rgba(55,65,81,.08); --ax-p-border:rgba(55,65,81,.2); --ax-p-glow:rgba(55,65,81,.16);
}
/* Sucursales */
.mod-branch {
    --ax-p:#0369a1; --ax-p-dark:#075985;
    --ax-p-bg:rgba(3,105,161,.08); --ax-p-border:rgba(3,105,161,.2); --ax-p-glow:rgba(3,105,161,.16);
}
/* Áreas */
.mod-area {
    --ax-p:#6d28d9; --ax-p-dark:#5b21b6;
    --ax-p-bg:rgba(109,40,217,.08); --ax-p-border:rgba(109,40,217,.2); --ax-p-glow:rgba(109,40,217,.16);
}

/* ── Hub module tag overrides (badge color per module) ── */
.hub-tag-loan     { color:#0891b2; background:rgba(8,145,178,.06);   border-color:rgba(8,145,178,.25); }
.hub-tag-assign   { color:#16a34a; background:rgba(22,163,74,.06);   border-color:rgba(22,163,74,.25); }
.hub-tag-assign-o { color:#7c3aed; background:rgba(124,58,237,.06);  border-color:rgba(124,58,237,.25); }
.hub-tag-disposal { color:#dc2626; background:rgba(220,38,38,.06);   border-color:rgba(220,38,38,.25); }
.hub-tag-license  { color:#9333ea; background:rgba(147,51,234,.06);  border-color:rgba(147,51,234,.25); }
.hub-tag-reports  { color:#059669; background:rgba(5,150,105,.06);   border-color:rgba(5,150,105,.25); }
.hub-tag-docs     { color:#4338ca; background:rgba(67,56,202,.06);   border-color:rgba(67,56,202,.25); }
.hub-tag-audit    { color:#b45309; background:rgba(180,83,9,.06);    border-color:rgba(180,83,9,.25); }
.hub-tag-collab   { color:#0f4c81; background:rgba(15,76,129,.06);   border-color:rgba(15,76,129,.25); }

/* ── Back button in hub header ─────────────────────────────────── */
.hub-back-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: .28rem .75rem;
    border-radius: var(--ax-r-xs);
    font-size: .76rem; font-weight: 600;
    background: var(--ax-surface-2);
    color: var(--ax-text-2) !important;
    border: 1.5px solid var(--ax-border-2);
    text-decoration: none !important;
    transition: all var(--ax-t);
    white-space: nowrap;
}
.hub-back-btn:hover {
    background: var(--ax-surface);
    border-color: var(--ax-p);
    color: var(--ax-p) !important;
}
.hub-back-btn i { font-size: .65rem; }

/* ══════════════════════════════════════════════════════════════════
   TEMA ENGINE — aplica CSS vars + guarda en localStorage
   (se inyecta una sola vez en el <head> via include parcial)
   ══════════════════════════════════════════════════════════════════ */
</style>
<script>
(function axThemeInit() {
    var root = document.documentElement;

    function hexToRgba(h, a) {
        var r=parseInt(h.slice(1,3),16), g=parseInt(h.slice(3,5),16), b=parseInt(h.slice(5,7),16);
        return 'rgba('+r+','+g+','+b+','+a+')';
    }
    function lightenDarken(hex, amt) {
        var r=Math.max(0,Math.min(255,parseInt(hex.slice(1,3),16)+amt));
        var g=Math.max(0,Math.min(255,parseInt(hex.slice(3,5),16)+amt));
        var b=Math.max(0,Math.min(255,parseInt(hex.slice(5,7),16)+amt));
        return '#'+[r,g,b].map(function(x){return x.toString(16).padStart(2,'0');}).join('');
    }
    function applyPrimary(h) {
        root.style.setProperty('--ax-p',        h);
        root.style.setProperty('--ax-p-dark',   lightenDarken(h, -20));
        root.style.setProperty('--ax-p-bg',     hexToRgba(h, 0.08));
        root.style.setProperty('--ax-p-glow',   hexToRgba(h, 0.16));
        root.style.setProperty('--ax-p-border', hexToRgba(h, 0.25));
    }

    /* ── 1. Color global guardado ──────────────────────────────── */
    var stored = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
    if (stored.primary) applyPrimary(stored.primary);

    /* ── 2. Color por módulo (override si modo = 'custom') ──────── */
    var mods = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
    if (mods.mode === 'custom' && mods.colors) {
        var path = window.location.pathname;
        var MAP = [
            ['otro-disposals',   ['/assets/disposals']],
            ['otro-loans',       ['/assets/loans']],
            ['otro-assignments', ['/assets/assignments']],
            ['otro-assets',      ['/assets', '/otro']],
            ['ti-disposals',     ['/tech/disposals']],
            ['ti-loans',         ['/tech/loans']],
            ['ti-assignments',   ['/tech/assignments']],
            ['ti-assets',        ['/tech/assets', '/tech']],
            ['axi',              ['/ai']],
            ['admin',            ['/admin']],
        ];
        for (var i = 0; i < MAP.length; i++) {
            var key   = MAP[i][0];
            var paths = MAP[i][1];
            var color = mods.colors[key];
            if (!color) continue;
            for (var j = 0; j < paths.length; j++) {
                if (path.startsWith(paths[j])) { applyPrimary(color); break; }
            }
        }
    }

    /* ── APIs globales (usadas desde Configuración) ─────────────── */
    window.axApplyTheme = function(opts) {
        var cur = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
        Object.assign(cur, opts);
        localStorage.setItem('axvos_theme', JSON.stringify(cur));
        if (opts.primary !== undefined) applyPrimary(opts.primary);
    };
    window.axApplyModuleColor = function(key, hex) {
        var mods = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
        if (!mods.colors) mods.colors = {};
        if (hex) mods.colors[key] = hex;
        else     delete mods.colors[key];
        localStorage.setItem('axvos_modules', JSON.stringify(mods));
    };
    window.axSetModuleMode = function(mode) {
        var mods = JSON.parse(localStorage.getItem('axvos_modules') || '{}');
        mods.mode = mode;
        localStorage.setItem('axvos_modules', JSON.stringify(mods));
        if (mode === 'unified') {
            var th = JSON.parse(localStorage.getItem('axvos_theme') || '{}');
            applyPrimary(th.primary || '#00b4d8');
        }
    };
    window.axResetTheme = function() {
        localStorage.removeItem('axvos_theme');
        localStorage.removeItem('axvos_modules');
        applyPrimary('#00b4d8');
    };
})();
</script>
