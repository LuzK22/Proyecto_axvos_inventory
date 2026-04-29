<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $acta->acta_number }} - Editor AXVOS</title>

    <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">

    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
            overflow: hidden;
            background: #0d1b2a;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }

        #axvos-topbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 9999;
            height: 48px;
            background: linear-gradient(90deg, #0d1b2a 0%, #112240 100%);
            border-bottom: 2px solid #00b4d8;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 12px;
        }
        #axvos-topbar .ax-brand {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #fff;
            font-size: .82rem;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
        }
        #axvos-topbar .ax-brand img {
            width: 28px;
            height: 28px;
            border-radius: 6px;
        }
        #axvos-topbar .ax-divider {
            width: 1px;
            height: 24px;
            background: rgba(255,255,255,.2);
            flex-shrink: 0;
        }
        #axvos-topbar .ax-acta {
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }
        #axvos-topbar .ax-acta-code {
            font-size: .82rem;
            font-weight: 700;
            color: #00b4d8;
            line-height: 1.1;
            white-space: nowrap;
        }
        #axvos-topbar .ax-acta-label {
            font-size: .62rem;
            color: rgba(255,255,255,.45);
            text-transform: uppercase;
            letter-spacing: .05em;
        }
        #axvos-topbar .ax-spacer { flex: 1; }

        #save-badge {
            font-size: .65rem;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 20px;
            white-space: nowrap;
            transition: background .3s, color .3s;
        }
        .sb-loading  { background: rgba(255,255,255,.1); color: rgba(255,255,255,.55); }
        .sb-ready    { background: rgba(245,158,11,.18); color: #fbbf24; }
        .sb-saving   { background: rgba(59,130,246,.18); color: #60a5fa; }
        .sb-saved    { background: rgba(16,185,129,.18); color: #34d399; }
        .sb-error    { background: rgba(239,68,68,.18); color: #f87171; }

        .ax-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 5px;
            border: none;
            font-size: .76rem;
            font-weight: 600;
            cursor: pointer;
            transition: filter .15s, opacity .15s;
            white-space: nowrap;
            text-decoration: none;
        }
        .ax-btn:disabled { opacity: .45; cursor: not-allowed; }
        .ax-btn:not(:disabled):hover { filter: brightness(1.1); }
        .ax-btn-outline {
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.2);
            color: #fff;
        }
        .ax-btn-green { background: #059669; color: #fff; }
        .ax-btn-red { background: #dc2626; color: #fff; }

        #axvos-editor-wrap {
            position: fixed;
            top: 48px;
            left: 0;
            right: 0;
            bottom: 0;
            background: #fff;
        }
        #onlyoffice-editor {
            width: 100%;
            height: 100%;
        }

        #banner-load-error, #banner-flash {
            position: fixed;
            top: 48px;
            left: 0;
            right: 0;
            z-index: 9999;
            padding: 10px 16px;
            font-size: .84rem;
            display: none;
        }
        #banner-load-error { background: #7f1d1d; color: #fca5a5; }
        #banner-flash.flash-error   { background: #7f1d1d; color: #fca5a5; }
        #banner-flash.flash-success { background: #14532d; color: #86efac; }
        #banner-load-error.open, #banner-flash.open { display: flex; align-items: center; gap: 10px; }
    </style>
</head>
<body>
<div id="axvos-topbar">
    <div class="ax-brand">
        @php $logo = \App\Models\Setting::get('logo_url'); @endphp
        @if($logo)
            <img src="{{ $logo }}" alt="AXVOS">
        @else
            <div style="width:28px;height:28px;background:linear-gradient(135deg,#0ea5e9,#0369a1);border-radius:6px;display:flex;align-items:center;justify-content:center;">
                <span style="font-size:.7rem;font-weight:900;color:#fff;">AX</span>
            </div>
        @endif
        <span class="d-none d-sm-inline">AXVOS</span>
    </div>

    <div class="ax-divider"></div>

    <div class="ax-acta">
        <span class="ax-acta-code">
            <i class="fas fa-file-excel mr-1" style="color:#22c55e;font-size:.75rem;"></i>
            {{ $acta->acta_number }}
        </span>
        <span class="ax-acta-label">Editor con formato original</span>
    </div>

    <div class="ax-divider"></div>

    <span id="save-badge" class="sb-loading">
        <i class="fas fa-clock mr-1" style="font-size:.55rem;"></i>Cargando editor...
    </span>

    <div class="ax-spacer"></div>

    <button type="button" id="btn-volver" class="ax-btn ax-btn-outline" onclick="axvosVolver()" title="Guardar y volver al acta">
        <i class="fas fa-arrow-left"></i>
        <span class="d-none d-md-inline">Volver</span>
    </button>
</div>

{{-- Banner de error del editor (no pudo cargar api.js) --}}
<div id="banner-load-error">
    <i class="fas fa-times-circle" style="font-size:1.1rem;flex-shrink:0;"></i>
    <span>
        <strong>El editor no pudo cargarse.</strong>
        Verifica que el servidor ONLYOFFICE este activo y accesible.
    </span>
    <a href="{{ route('actas.excel.draft.edit', $acta) }}"
       style="background:#fee2e2;color:#991b1b;padding:4px 10px;border-radius:4px;font-size:.76rem;font-weight:600;text-decoration:none;white-space:nowrap;">
        <i class="fas fa-table mr-1"></i> Editor basico
    </a>
</div>

{{-- Banner para mensajes flash (errores o éxito redirigidos desde el backend) --}}
@if(session('error'))
<div id="banner-flash" class="flash-error open">
    <i class="fas fa-exclamation-circle" style="font-size:1.1rem;flex-shrink:0;"></i>
    <span>{{ session('error') }}</span>
    <a href="{{ route('actas.show', $acta) }}"
       style="margin-left:auto;background:#fee2e2;color:#991b1b;padding:4px 10px;border-radius:4px;font-size:.76rem;font-weight:600;text-decoration:none;white-space:nowrap;">
        <i class="fas fa-arrow-left mr-1"></i> Volver al acta
    </a>
</div>
@elseif(session('success'))
<div id="banner-flash" class="flash-success open">
    <i class="fas fa-check-circle" style="font-size:1.1rem;flex-shrink:0;"></i>
    <span>{{ session('success') }}</span>
</div>
<script>setTimeout(function(){ var b=document.getElementById('banner-flash'); if(b) b.style.display='none'; }, 2500);</script>
@endif

<div id="axvos-editor-wrap">
    <div id="onlyoffice-editor"></div>
</div>

<script src="{{ asset('vendor/adminlte/plugins/jquery/jquery.min.js') }}"></script>
<script src="{{ $documentServerUrl }}/web-apps/apps/api/documents/api.js" onerror="showLoadError()"></script>
<script>
(function () {
    'use strict';

    const EDITOR_CONFIG = @json($config);
    const JWT_TOKEN    = @json($jwtToken);
    const JWT_HEADER   = @json($jwtHeader);
    const JWT_PREFIX   = @json($jwtPrefix);
    const SAVE_URL     = @json(route('actas.excel.draft.save-from-url', $acta));
    const BACK_URL     = @json(route('actas.show', $acta));
    const USE_DIRECT_CALLBACK = @json($useDirectCallback ?? false);
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const $badge = document.getElementById('save-badge');
    function setBadge(cls, icon, text) {
        if (!$badge) return;
        $badge.className = cls;
        $badge.innerHTML = '<i class="fas ' + icon + '" style="font-size:.55rem;margin-right:4px;"></i>' + text;
    }
    function badgeLoading() { setBadge('sb-loading', 'fa-clock',         'Cargando editor...'); }
    function badgeReady()   { setBadge('sb-ready',   'fa-edit',          'Listo para editar'); }
    function badgeSaving()  { setBadge('sb-saving',  'fa-spinner fa-spin','Guardando...'); }
    function badgeSaved(t)  { setBadge('sb-saved',   'fa-check-circle',  'Guardado ' + (t || '')); }
    function badgeError(m)  { setBadge('sb-error',   'fa-exclamation-circle', m || 'Error al guardar'); }

    window.showLoadError = function () {
        document.getElementById('banner-load-error')?.classList.add('open');
    };

    let isSaving        = false;
    let connectorInst   = null;
    let docEditorInst   = null;
    let saveFallbackTimer = null;
    let hasUnsavedChanges = false;
    let pendingNavigate   = false;

    function ensureConnector() {
        if (connectorInst) return true;
        if (!docEditorInst || typeof docEditorInst.createConnector !== 'function') return false;
        try { connectorInst = docEditorInst.createConnector(); return !!connectorInst; }
        catch (e) { console.warn('[AXVOS] createConnector failed', e); return false; }
    }

    function getSaveUrlFromEvent(event) {
        return event?.data?.url || event?.data?.fileUrl || event?.data?.documentUrl || event?.url || event?.fileUrl || null;
    }

    // ── "Volver" con confirmación si hay cambios sin guardar ──────────────────
    window.axvosVolver = function () {
        if (!hasUnsavedChanges) { window.location.href = BACK_URL; return; }
        if (confirm('Hay cambios sin guardar.\n\nPresiona Aceptar para guardar y salir, o Cancelar para quedarte.')) {
            pendingNavigate = true;
            axvosSaveWeb();
        }
    };

    // ── Proxy-save: descarga el archivo de OO y lo sube a AXVOS ──────────────
    async function saveViaProxy(fileUrl) {
        if (saveFallbackTimer) { clearTimeout(saveFallbackTimer); saveFallbackTimer = null; }
        if (!fileUrl) { badgeError('Sin URL de archivo'); return; }
        if (isSaving) return;
        isSaving = true;
        badgeSaving();
        try {
            const res  = await fetch(SAVE_URL, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({ file_url: fileUrl })
            });
            const data = await res.json().catch(() => ({}));
            if (data.success) {
                hasUnsavedChanges = false;
                badgeSaved(data.saved_at ?? new Date().toLocaleTimeString());
                if (pendingNavigate) { window.location.href = BACK_URL; return; }
            } else {
                pendingNavigate = false;
                badgeError(data.message ?? 'Error al guardar');
            }
        } catch (e) {
            pendingNavigate = false;
            badgeError('Error de red');
            console.error('[AXVOS] saveViaProxy', e);
        } finally {
            isSaving = false;
        }
    }

    // ── Disparar descarga → onDownloadAs → saveViaProxy ──────────────────────
    window.axvosSaveWeb = function () {
        if (isSaving) return;
        badgeSaving();
        if (saveFallbackTimer) { clearTimeout(saveFallbackTimer); saveFallbackTimer = null; }
        const tryDownload = (inst) => {
            if (inst && typeof inst.downloadAs === 'function') {
                try {
                    inst.downloadAs({ fileType: 'xlsx' });
                    saveFallbackTimer = setTimeout(() => {
                        badgeError('Sin respuesta del editor'); isSaving = false;
                    }, 6000);
                    return true;
                } catch (e) { console.warn('[AXVOS] downloadAs error', e); }
            }
            return false;
        };
        if (!tryDownload(docEditorInst)) {
            ensureConnector();
            if (!tryDownload(connectorInst)) {
                badgeError('Editor no listo'); isSaving = false;
            }
        }
    };

    if (typeof DocsAPI === 'undefined') { showLoadError(); return; }

    const cfg = EDITOR_CONFIG;
    if (JWT_TOKEN) {
        cfg.token = JWT_TOKEN;
        cfg.editorConfig = cfg.editorConfig || {};
        cfg.editorConfig.headers = cfg.editorConfig.headers || {};
        cfg.editorConfig.headers[JWT_HEADER] = (JWT_PREFIX || '') + JWT_TOKEN;
        cfg.editorConfig.customization = cfg.editorConfig.customization || {};
        cfg.editorConfig.customization.requestToken = false;
    }

    cfg.events = cfg.events || {};
    cfg.events.onAppReady    = function () { badgeReady(); ensureConnector(); };
    cfg.events.onDocumentReady = function () {
        ensureConnector();
        document.getElementById('btn-pdf')?.removeAttribute('disabled');
    };
    cfg.events.onDocumentStateChange = function (event) {
        if (event?.data === true) {
            hasUnsavedChanges = true;
            setBadge('sb-ready', 'fa-edit', 'Cambios sin guardar');
            ensureConnector();
        } else if (event?.data === false) {
            if (USE_DIRECT_CALLBACK) {
                // OO llamará al callback que guarda en AXVOS
                hasUnsavedChanges = false;
                badgeSaved(new Date().toLocaleTimeString());
            }
            // Sin callback: el save nativo de OO no llega a AXVOS.
            // El usuario debe usar el ícono guardar de OO (que sí guarda vía callback).
        }
    };
    cfg.events.onRequestSave = function (event) {
        console.log('[AXVOS] onRequestSave event', event);
        const url = getSaveUrlFromEvent(event);
        if (url) {
            saveViaProxy(url);
            return;
        }
        window.axvosSaveWeb();
    };
    cfg.events.onRequestSaveAs = function (event) {
        const url = getSaveUrlFromEvent(event);
        if (url) saveViaProxy(url);
        else badgeError('No se obtuvo URL del archivo');
    };
    cfg.events.onDownloadAs = function (event) {
        const url = getSaveUrlFromEvent(event);
        if (url) saveViaProxy(url);
        else badgeError('No se obtuvo URL de descarga');
    };
    cfg.events.onError = function (event) {
        console.error('[AXVOS] OnlyOffice error event', event);
        const code = event?.data?.errorCode;
        if (code === -1) showLoadError();
    };

    // Advertir si el usuario cierra/navega con cambios sin guardar
    window.addEventListener('beforeunload', function (e) {
        if (hasUnsavedChanges) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    badgeLoading();
    docEditorInst = new DocsAPI.DocEditor('onlyoffice-editor', cfg);
}());
</script>
</body>
</html>
