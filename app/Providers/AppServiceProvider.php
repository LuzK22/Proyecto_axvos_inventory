<?php

namespace App\Providers;

use App\Events\AccountLocked;
use App\Events\ActaStatusChanged;
use App\Events\AssetDisposed;
use App\Events\AssetReturned;
use App\Events\AssignmentCreated;
use App\Events\LoanCreated;
use App\Events\LoanReturned;
use App\Listeners\LogAuthEvent;
use App\Listeners\SendAccountLockedNotification;
use App\Listeners\SendActaStatusNotification;
use App\Listeners\SendAssetDisposedNotification;
use App\Listeners\SendAssignmentNotification;
use App\Listeners\SendLoanCreatedNotification;
use App\Models\Asset;
use App\Models\DeletionRequest;
use App\Models\User;
use App\Policies\AssetPolicy;
use App\Policies\DeletionRequestPolicy;
use App\Policies\UserPolicy;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // ── Policies de autorización ───────────────────────────────────
        Gate::policy(Asset::class, AssetPolicy::class);
        Gate::policy(DeletionRequest::class, DeletionRequestPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        // ── Rate limiters nombrados ────────────────────────────────────
        // Phase 3. Se aplican via middleware 'throttle:<nombre>' en routes/web.php.
        // Razon: los endpoints de IA llaman a una API paga y son vector de abuso
        // (flood, scraping, prompt stuffing). Limite por usuario autenticado.
        RateLimiter::for('ai', function ($request) {
            $userId = optional($request->user())->id ?: $request->ip();
            return [
                Limit::perMinute(15)->by('ai:min:' . $userId),
                Limit::perDay(300)->by('ai:day:' . $userId),
            ];
        });

        // Escrituras (POST/PUT/PATCH/DELETE) sobre activos, asignaciones, prestamos,
        // actas, devoluciones. Razon: bloquear scripts que generen records masivos o
        // intenten exhaustion (codigo correlativo, FK contention) en bursts.
        // Identificador: usuario autenticado, fallback a IP.
        RateLimiter::for('writes', function ($request) {
            $userId = optional($request->user())->id ?: $request->ip();
            return [
                Limit::perMinute(60)->by('writes:min:' . $userId),
                Limit::perHour(600)->by('writes:hour:' . $userId),
            ];
        });

        // Endpoints sensibles de admin (backup, settings, eliminacion fisica de
        // registros). Limite estricto: pocas operaciones por minuto bastan.
        RateLimiter::for('admin-sensitive', function ($request) {
            $userId = optional($request->user())->id ?: $request->ip();
            return Limit::perMinute(10)->by('admin:min:' . $userId);
        });

        // Login: prevenir brute force. Identificador combina IP + email enviado.
        RateLimiter::for('login', function ($request) {
            $email = (string) $request->input('email', '');
            return [
                Limit::perMinute(5)->by('login:' . $request->ip()),
                Limit::perMinute(5)->by('login:' . strtolower($email) . '|' . $request->ip()),
            ];
        });

        // ── Listeners de autenticación (log de acceso) ─────────────────
        $listener = new LogAuthEvent();
        Event::listen(Login::class,  fn($e) => $listener->handleLogin($e));
        Event::listen(Logout::class, fn($e) => $listener->handleLogout($e));
        Event::listen(Failed::class, fn($e) => $listener->handleFailed($e));

        // ── Eventos de negocio AXVOS ────────────────────────────────────
        Event::listen(AccountLocked::class,    SendAccountLockedNotification::class);
        Event::listen(AssignmentCreated::class, SendAssignmentNotification::class);
        Event::listen(ActaStatusChanged::class, SendActaStatusNotification::class);
        Event::listen(LoanCreated::class,       SendLoanCreatedNotification::class);
        Event::listen(AssetDisposed::class,     SendAssetDisposedNotification::class);
        // AssetReturned and LoanReturned are registered hooks for future listeners
        Event::listen(AssetReturned::class, fn() => null);
        Event::listen(LoanReturned::class,  fn() => null);

        // ── Logo dinámico desde Configuración ─────────────────────────
        // Si la empresa subió su logo en Administración → Configuración,
        // reemplaza el logo del sidebar de AdminLTE automáticamente.
        try {
            if (\Schema::hasTable('settings')) {
                $logo = \App\Models\Setting::where('key', 'company_logo')->value('value');

                if ($logo) {
                    // Reemplaza el logo en el sidebar
                    config(['adminlte.logo_img'    => $logo]);
                    config(['adminlte.logo_img_xl' => $logo]);
                }

                // Nombre del sistema dinámico (solo el título del browser, no el logo)
                $systemName = \App\Models\Setting::where('key', 'system_name')->value('value');
                if ($systemName) {
                    config(['adminlte.title' => $systemName]);
                    // El logo visual (sidebar) mantiene sus colores definidos en este config
                }
            }
        } catch (\Exception $e) {
            // Si la BD no está lista aún (migraciones), no rompe la app
        }

        // ── Compartir configuración con todas las vistas ───────────────
        View::composer('*', function ($view) {
            try {
                if (\Schema::hasTable('settings')) {
                    $view->with('appSettings', \App\Models\Setting::all()->keyBy('key'));
                }
            } catch (\Exception $e) {
                $view->with('appSettings', collect());
            }
        });
    }
}
