/**
 * AXVOS INVENTORY — Global UI enhancements
 *
 * Scrollbar hover en Chrome/Edge:
 * - Elementos normales (content-wrapper): clase en body funciona.
 * - Elementos position:fixed (main-sidebar): Chrome no propaga recálculo
 *   desde body. La clase debe ponerse en el propio elemento fixed.
 */
document.addEventListener('DOMContentLoaded', function () {

    /* ── Sidebar de módulos: clase en .main-sidebar (position:fixed) ── */
    const mainSidebar = document.querySelector('.main-sidebar');
    if (mainSidebar) {
        mainSidebar.addEventListener('mouseenter', () => mainSidebar.classList.add('sb-hover'));
        mainSidebar.addEventListener('mouseleave', () => mainSidebar.classList.remove('sb-hover'));
    }

    /* ── Contenido principal: clase en body (elemento normal) ───────── */
    const content = document.querySelector('.content-wrapper');
    if (content) {
        content.addEventListener('mouseenter', () => document.body.classList.add('axvos-sb-content-hover'));
        content.addEventListener('mouseleave', () => document.body.classList.remove('axvos-sb-content-hover'));
    }

    /* ═══════════════════════════════════════════════════════════════
       SESSION TIMEOUT — Cierre automático por inactividad
       Tiempo de aviso: WARN_MINUTES antes del timeout.
       Logout URL: /logout via form POST con CSRF.
    ═══════════════════════════════════════════════════════════════ */
    (function () {
        // Solo aplicar si el usuario está autenticado (hay un meta user-id)
        const isAuth = document.querySelector('meta[name="user-id"]') ||
                       document.querySelector('.main-sidebar .brand-link'); // elemento del layout admin
        if (!isAuth) return;

        const TIMEOUT_MS  = 30 * 60 * 1000; // 30 minutos de inactividad → logout
        const WARN_MS     = 28 * 60 * 1000; // avisar 2 minutos antes
        const CSRF        = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        let warnTimer   = null;
        let logoutTimer = null;
        let warnToast   = null;

        const cancelTimers = () => {
            clearTimeout(warnTimer);
            clearTimeout(logoutTimer);
            if (warnToast) { warnToast.remove(); warnToast = null; }
        };

        const doLogout = () => {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '/logout';
            const csrf = document.createElement('input');
            csrf.type  = 'hidden';
            csrf.name  = '_token';
            csrf.value = CSRF || '';
            form.appendChild(csrf);
            document.body.appendChild(form);
            form.submit();
        };

        const showWarn = () => {
            if (warnToast) return;

            // Backdrop semi-opaco para que el aviso NO pase desapercibido
            warnToast = document.createElement('div');
            warnToast.id = 'ax-session-warn';
            warnToast.innerHTML = `
                <div style="position:fixed;inset:0;z-index:99998;background:rgba(13,27,42,.45);
                            display:flex;align-items:center;justify-content:center;">
                    <div style="background:#0d1b2a;color:#fff;border:1.5px solid #00b4d8;
                                border-radius:14px;padding:28px 32px;max-width:380px;width:90%;
                                box-shadow:0 8px 40px rgba(0,0,0,.5);font-size:.84rem;text-align:center;">
                        <div style="width:52px;height:52px;border-radius:50%;background:rgba(0,180,216,.15);
                                    border:2px solid #00b4d8;display:flex;align-items:center;
                                    justify-content:center;margin:0 auto 14px;font-size:1.4rem;">
                            <i class="fas fa-clock" style="color:#00b4d8;"></i>
                        </div>
                        <div style="font-weight:700;font-size:1rem;margin-bottom:8px;color:#fff;">
                            Sesión por expirar
                        </div>
                        <div style="color:rgba(255,255,255,.75);margin-bottom:18px;line-height:1.5;">
                            Tu sesión se cerrará en
                            <strong id="axSessionCountdown" style="color:#00b4d8;font-size:1.1rem;">2:00</strong>
                            por inactividad.
                        </div>
                        <button onclick="axSession.reset()"
                                style="padding:9px 28px;border-radius:8px;background:#00b4d8;
                                       color:#fff;border:none;font-weight:700;cursor:pointer;
                                       font-size:.82rem;letter-spacing:.01em;width:100%;">
                            <i class="fas fa-check mr-1"></i> Continuar sesión
                        </button>
                    </div>
                </div>`;
            document.body.appendChild(warnToast);

            // Countdown visual — el toast NO desaparece hasta que el usuario haga click
            let secs = 120;
            const cd = document.getElementById('axSessionCountdown');
            const tick = setInterval(() => {
                secs--;
                if (secs <= 0) { clearInterval(tick); return; }
                const m = Math.floor(secs / 60);
                const s = secs % 60;
                if (cd) cd.textContent = `${m}:${s.toString().padStart(2,'0')}`;
            }, 1000);
        };

        const startTimers = () => {
            cancelTimers();
            warnTimer   = setTimeout(showWarn,  WARN_MS);
            logoutTimer = setTimeout(doLogout,  TIMEOUT_MS);
        };

        // Exponer reset para el botón del toast
        window.axSession = {
            reset() {
                cancelTimers();
                startTimers();
            }
        };

        // Resetear SOLO cuando el toast de advertencia NO está visible.
        // Si está visible: el usuario DEBE hacer click en "Continuar sesión" —
        // el simple movimiento del mouse NO descarta el aviso.
        ['click','keydown','mousemove','scroll','touchstart'].forEach(ev => {
            document.addEventListener(ev, () => {
                if (!warnToast) {
                    clearTimeout(warnTimer);
                    clearTimeout(logoutTimer);
                    warnTimer   = setTimeout(showWarn,  WARN_MS);
                    logoutTimer = setTimeout(doLogout,  TIMEOUT_MS);
                }
            }, { passive: true });
        });

        startTimers();
    })();

});
