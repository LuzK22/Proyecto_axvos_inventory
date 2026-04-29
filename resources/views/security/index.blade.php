@extends('adminlte::page')

@section('title', 'Centro de Seguridad')

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
    <div class="d-flex align-items-center" style="gap:12px;">
        <div style="width:40px;height:40px;border-radius:9px;background:rgba(220,38,38,.08);border:1.5px solid rgba(220,38,38,.2);display:flex;align-items:center;justify-content:center;color:#dc2626;font-size:1.15rem;flex-shrink:0;">
            <i class="fas fa-shield-alt"></i>
        </div>
        <div>
            <h1 class="m-0" style="font-size:1.1rem;font-weight:800;color:var(--ax-text,#1e293b);line-height:1.1;">Centro de Seguridad</h1>
            <p style="font-size:.72rem;color:var(--ax-text-2,#64748b);margin:1px 0 0;">2FA · Contraseña · Sesiones · Actividad</p>
        </div>
    </div>
    <a href="{{ route('dashboard') }}"
       style="display:inline-flex;align-items:center;gap:5px;padding:6px 13px;border-radius:20px;background:var(--ax-surface,#fff);color:var(--ax-text-2,#64748b);font-size:.74rem;font-weight:600;text-decoration:none;border:1.5px solid var(--ax-border,#e2e8f0);transition:all .15s;"
       onmouseover="this.style.borderColor='var(--ax-p,#00b4d8)';this.style.color='var(--ax-p,#00b4d8)'"
       onmouseout="this.style.borderColor='var(--ax-border,#e2e8f0)';this.style.color='var(--ax-text-2,#64748b)'">
        <i class="fas fa-arrow-left"></i> Dashboard
    </a>
</div>
@stop

@section('content')

@include('partials._alerts')

@if($errors->any())
    <div style="background:rgba(220,38,38,.07);border:1px solid rgba(220,38,38,.2);border-radius:10px;padding:12px 16px;margin-bottom:1rem;">
        <div style="font-weight:700;font-size:.8rem;color:#dc2626;margin-bottom:6px;"><i class="fas fa-exclamation-circle mr-1"></i> Errores</div>
        <ul style="margin:0;padding-left:16px;font-size:.78rem;color:var(--ax-text,#1e293b);">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- ── Códigos de recuperación (solo se muestran una vez al activar o regenerar) ── --}}
@if(session('recovery_codes'))
    <div style="background:rgba(217,119,6,.07);border:1px solid rgba(217,119,6,.25);border-radius:10px;padding:14px 16px;margin-bottom:1.2rem;">
        <div style="font-weight:700;font-size:.82rem;color:#d97706;margin-bottom:6px;">
            <i class="fas fa-key mr-1"></i> Guarda estos códigos de recuperación ahora
        </div>
        <p style="font-size:.76rem;color:var(--ax-text,#1e293b);margin:0 0 10px;">
            Úsalos si pierdes acceso a tu app autenticadora. <strong>Cada código solo funciona una vez.</strong>
            Esta es la única vez que se muestran.
        </p>
        <div class="row">
            @foreach(session('recovery_codes') as $code)
                <div class="col-6 col-md-3 mb-1">
                    <code style="display:block;text-align:center;background:var(--ax-surface,#fff);border:1px solid var(--ax-border,#e5e7eb);border-radius:7px;padding:5px 8px;font-size:.78rem;font-weight:700;">{{ $code }}</code>
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- ── PUNTUACIÓN DE SEGURIDAD ── --}}
@php
    $scoreColor  = $score >= 80 ? '#16a34a' : ($score >= 50 ? '#d97706' : '#dc2626');
    $scoreLabel  = $score >= 80 ? 'Seguridad alta' : ($score >= 50 ? 'Seguridad media' : 'Seguridad baja');
    $scoreIcon   = $score >= 80 ? 'fa-shield-alt' : ($score >= 50 ? 'fa-exclamation-triangle' : 'fa-times-circle');
    $scoreBg     = $score >= 80 ? 'rgba(22,163,74,.08)'  : ($score >= 50 ? 'rgba(217,119,6,.08)'  : 'rgba(220,38,38,.08)');
    $scoreBorder = $score >= 80 ? 'rgba(22,163,74,.25)'  : ($score >= 50 ? 'rgba(217,119,6,.25)'  : 'rgba(220,38,38,.25)');
@endphp

<div style="background:var(--ax-surface,#fff);border:1px solid var(--ax-border,#e5e7eb);border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.06);border-left:4px solid {{ $scoreColor }};padding:16px 18px;margin-bottom:1.2rem;">
    <div class="d-flex align-items-center flex-wrap" style="gap:14px;">
        <div style="width:48px;height:48px;border-radius:50%;background:{{ $scoreBg }};border:1.5px solid {{ $scoreBorder }};display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="fas {{ $scoreIcon }}" style="color:{{ $scoreColor }};font-size:1.15rem;"></i>
        </div>
        <div class="flex-grow-1">
            <div style="font-weight:700;font-size:.85rem;color:{{ $scoreColor }};">{{ $scoreLabel }}</div>
            <div style="height:7px;background:rgba(0,0,0,.07);border-radius:4px;margin-top:7px;width:min(220px,100%);overflow:hidden;">
                <div style="height:100%;width:{{ $score }}%;background:{{ $scoreColor }};border-radius:4px;transition:width .4s;"></div>
            </div>
        </div>
        <div style="font-size:1.6rem;font-weight:900;color:{{ $scoreColor }};flex-shrink:0;line-height:1;">
            {{ $score }}<span style="font-size:.72rem;font-weight:400;color:var(--ax-text-2,#64748b);">/100</span>
        </div>
        @if($score < 100)
        <div style="font-size:.72rem;color:var(--ax-text-2,#64748b);min-width:160px;">
            <div style="font-weight:700;margin-bottom:4px;">Mejora tu puntuación:</div>
            @if(!$user->hasTwoFactorEnabled())
            <div style="margin-bottom:2px;"><i class="fas fa-plus-circle" style="color:#16a34a;margin-right:3px;"></i> Activa 2FA <strong>(+50 pts)</strong></div>
            @endif
            @if($user->passwordExpired(90))
            <div style="margin-bottom:2px;"><i class="fas fa-plus-circle" style="color:#16a34a;margin-right:3px;"></i> Actualiza contraseña <strong>(+30 pts)</strong></div>
            @endif
            @if(!$user->hasTwoFactorRecoveryCodes())
            <div><i class="fas fa-plus-circle" style="color:#16a34a;margin-right:3px;"></i> Genera códigos <strong>(+20 pts)</strong></div>
            @endif
        </div>
        @else
        <div style="font-size:.75rem;color:#16a34a;"><i class="fas fa-check-circle mr-1"></i> ¡Cuenta completamente protegida!</div>
        @endif
    </div>
</div>

<div class="row">

    {{-- ── COLUMNA IZQUIERDA ── --}}
    <div class="col-lg-8">

        {{-- ■ Autenticación de Dos Factores (2FA) ── --}}
        <div id="2fa" style="background:var(--ax-surface,#fff);border:1px solid var(--ax-border,#e5e7eb);border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.06);overflow:hidden;margin-bottom:1.2rem;border-left:3px solid #dc2626;">
            <div style="padding:11px 16px;border-bottom:1px solid var(--ax-border,#e5e7eb);background:var(--ax-surface-2,#f8fafc);display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:.82rem;font-weight:700;color:var(--ax-text,#1e293b);display:flex;align-items:center;gap:7px;">
                    <i class="fas fa-mobile-alt" style="color:#dc2626;"></i> Autenticación de Dos Factores (2FA)
                </span>
                @if($user->hasTwoFactorEnabled())
                    <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 9px;border-radius:20px;font-size:.67rem;font-weight:700;background:rgba(22,163,74,.1);color:#16a34a;border:1px solid rgba(22,163,74,.25);">
                        <i class="fas fa-check"></i> Activo
                    </span>
                @else
                    <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 9px;border-radius:20px;font-size:.67rem;font-weight:700;background:rgba(220,38,38,.1);color:#dc2626;border:1px solid rgba(220,38,38,.25);">
                        <i class="fas fa-times"></i> No configurado
                    </span>
                @endif
            </div>
            <div style="padding:16px 18px;">
                @if($user->hasTwoFactorEnabled())
                    <p style="font-size:.78rem;color:var(--ax-text-2,#64748b);margin:0 0 14px;">
                        <i class="fas fa-shield-alt" style="color:#16a34a;margin-right:4px;"></i>
                        Tu cuenta está protegida con un segundo factor de autenticación (TOTP).
                        Configurado el <strong>{{ $user->two_factor_confirmed_at?->format('d/m/Y') }}</strong>.
                    </p>

                    {{-- Códigos de recuperación --}}
                    <div style="background:var(--ax-surface-2,#f8fafc);border:1px solid var(--ax-border,#e5e7eb);border-radius:9px;padding:11px 14px;margin-bottom:14px;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div style="font-size:.78rem;font-weight:700;color:var(--ax-text,#1e293b);margin-bottom:3px;">
                                    <i class="fas fa-key mr-1" style="opacity:.6;"></i> Códigos de recuperación
                                </div>
                                <div style="font-size:.72rem;color:var(--ax-text-2,#64748b);">
                                    @php $codesCount = count($user->twoFactorRecoveryCodes()); @endphp
                                    @if($codesCount > 0)
                                        Tienes <strong>{{ $codesCount }}</strong> código(s) disponible(s). Úsalos si pierdes acceso a tu app.
                                    @else
                                        <span style="color:#dc2626;font-weight:600;">
                                            <i class="fas fa-exclamation-triangle mr-1"></i>Sin códigos de recuperación. Genera nuevos ahora.
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <form method="POST" action="{{ route('security.2fa.recovery-codes') }}" class="ml-3 flex-shrink-0">
                                @csrf
                                <button type="submit"
                                        style="display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:20px;background:transparent;color:var(--ax-text-2,#64748b);font-size:.72rem;font-weight:600;border:1.5px solid var(--ax-border,#e2e8f0);cursor:pointer;transition:all .15s;"
                                        onmouseover="this.style.borderColor='var(--ax-p,#00b4d8)';this.style.color='var(--ax-p,#00b4d8)'"
                                        onmouseout="this.style.borderColor='var(--ax-border,#e2e8f0)';this.style.color='var(--ax-text-2,#64748b)'"
                                        onclick="return confirm('¿Regenerar códigos? Los anteriores quedarán invalidados.')">
                                    <i class="fas fa-sync-alt"></i> Regenerar
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Desactivar 2FA --}}
                    <button style="display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:20px;background:transparent;color:#dc2626;font-size:.74rem;font-weight:600;border:1.5px solid rgba(220,38,38,.3);cursor:pointer;transition:all .15s;"
                            data-toggle="collapse" data-target="#disableForm"
                            onmouseover="this.style.background='rgba(220,38,38,.07)'"
                            onmouseout="this.style.background='transparent'">
                        <i class="fas fa-times-circle"></i> Desactivar 2FA
                    </button>
                    <div class="collapse mt-3" id="disableForm">
                        <div style="background:rgba(220,38,38,.05);border:1px solid rgba(220,38,38,.2);border-radius:9px;padding:12px 14px;">
                            <p style="font-size:.74rem;color:#dc2626;margin:0 0 10px;">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                Esto eliminará la protección adicional de tu cuenta. Confirma con tu código TOTP actual.
                            </p>
                            <form method="POST" action="{{ route('2fa.disable') }}">
                                @csrf
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <input type="text" name="code"
                                           style="flex:1;padding:7px 13px;border-radius:20px;border:1.5px solid rgba(220,38,38,.3);background:var(--ax-surface,#fff);color:var(--ax-text,#1e293b);font-size:.78rem;outline:none;"
                                           placeholder="Código de 6 dígitos" maxlength="6"
                                           inputmode="numeric" autocomplete="one-time-code">
                                    <button type="submit"
                                            style="padding:7px 16px;border-radius:20px;background:#dc2626;color:#fff;font-size:.74rem;font-weight:700;border:none;cursor:pointer;flex-shrink:0;transition:background .15s;"
                                            onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
                                        Desactivar
                                    </button>
                                </div>
                                @error('code')
                                    <div style="color:#dc2626;font-size:.72rem;margin-top:4px;">{{ $message }}</div>
                                @enderror
                            </form>
                        </div>
                    </div>

                @else
                    <p style="font-size:.78rem;color:var(--ax-text-2,#64748b);margin:0 0 14px;">
                        <i class="fas fa-exclamation-triangle" style="color:#d97706;margin-right:4px;"></i>
                        Tu cuenta no tiene 2FA activo. Configúralo para proteger tu acceso con un segundo factor.
                    </p>
                    <a href="{{ route('2fa.setup') }}"
                       style="display:inline-flex;align-items:center;gap:6px;padding:7px 16px;border-radius:20px;background:#dc2626;color:#fff;font-size:.78rem;font-weight:700;text-decoration:none;transition:background .15s;"
                       onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
                        <i class="fas fa-shield-alt"></i> Configurar 2FA ahora
                    </a>
                @endif
            </div>
        </div>

        {{-- ■ Contraseña ── --}}
        <div id="password" style="background:var(--ax-surface,#fff);border:1px solid var(--ax-border,#e5e7eb);border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.06);overflow:hidden;margin-bottom:1.2rem;border-left:3px solid var(--ax-p,#00b4d8);">
            <div style="padding:11px 16px;border-bottom:1px solid var(--ax-border,#e5e7eb);background:var(--ax-surface-2,#f8fafc);display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:.82rem;font-weight:700;color:var(--ax-text,#1e293b);display:flex;align-items:center;gap:7px;">
                    <i class="fas fa-key" style="color:var(--ax-p,#00b4d8);"></i> Contraseña
                </span>
                @if($user->passwordExpired(90))
                    <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 9px;border-radius:20px;font-size:.67rem;font-weight:700;background:rgba(217,119,6,.1);color:#d97706;border:1px solid rgba(217,119,6,.25);">
                        <i class="fas fa-clock"></i> Desactualizada
                    </span>
                @else
                    <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 9px;border-radius:20px;font-size:.67rem;font-weight:700;background:rgba(22,163,74,.1);color:#16a34a;border:1px solid rgba(22,163,74,.25);">
                        <i class="fas fa-check"></i> Al día
                    </span>
                @endif
            </div>
            <div style="padding:16px 18px;">
                @php
                    $pwRef    = $user->password_changed_at ?? $user->created_at;
                    $pwDays   = $pwRef ? (int) $pwRef->diffInDays(now()) : null;
                    $pwExpiry = 90 - ($pwDays ?? 0);
                @endphp
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:10px;">
                    <div>
                        <div style="font-size:.78rem;color:var(--ax-text-2,#64748b);">
                            @if($user->password_changed_at)
                                Última actualización: <strong>{{ $user->password_changed_at->format('d/m/Y') }}</strong> (hace {{ $pwDays }} días)
                            @else
                                Sin cambios desde la creación de la cuenta ({{ $user->created_at->format('d/m/Y') }}).
                            @endif
                        </div>
                        @if($pwExpiry > 0)
                            <div style="font-size:.72rem;margin-top:4px;{{ $pwExpiry < 15 ? 'color:#dc2626;font-weight:700;' : 'color:var(--ax-text-2,#64748b);' }}">
                                <i class="fas fa-calendar-alt mr-1"></i> Expira en {{ $pwExpiry }} día(s) (política de 90 días)
                            </div>
                        @else
                            <div style="font-size:.72rem;margin-top:4px;color:#dc2626;font-weight:700;">
                                <i class="fas fa-exclamation-triangle mr-1"></i> Contraseña expirada — actualízala ahora
                            </div>
                        @endif
                    </div>
                    <a href="{{ route('profile.edit') }}#update-password-form"
                       style="display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:20px;{{ $user->passwordExpired(90) ? 'background:#dc2626;color:#fff;border:none;' : 'background:transparent;color:var(--ax-p,#00b4d8);border:1.5px solid var(--ax-p,#00b4d8);' }}font-size:.74rem;font-weight:700;text-decoration:none;cursor:pointer;flex-shrink:0;transition:all .15s;">
                        <i class="fas fa-lock"></i> Cambiar contraseña
                    </a>
                </div>
            </div>
        </div>

        {{-- ■ Sesiones Activas ── --}}
        <div id="sessions" style="background:var(--ax-surface,#fff);border:1px solid var(--ax-border,#e5e7eb);border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.06);overflow:hidden;margin-bottom:1.2rem;border-left:3px solid #7c3aed;">
            <div style="padding:11px 16px;border-bottom:1px solid var(--ax-border,#e5e7eb);background:var(--ax-surface-2,#f8fafc);display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:.82rem;font-weight:700;color:var(--ax-text,#1e293b);display:flex;align-items:center;gap:7px;">
                    <i class="fas fa-desktop" style="color:#7c3aed;"></i> Sesiones Activas
                </span>
                <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 9px;border-radius:20px;font-size:.67rem;font-weight:700;background:rgba(124,58,237,.1);color:#7c3aed;border:1px solid rgba(124,58,237,.2);">
                    {{ $sessions->count() }} sesión(es)
                </span>
            </div>
            <div>
                @forelse($sessions as $session)
                    <div style="display:flex;align-items:center;padding:11px 16px;{{ !$loop->last ? 'border-bottom:1px solid var(--ax-border,#e5e7eb);' : '' }}{{ $session->is_current ? 'background:rgba(124,58,237,.04);' : '' }}">
                        <div style="margin-right:12px;flex-shrink:0;width:34px;height:34px;border-radius:9px;background:rgba(124,58,237,.08);display:flex;align-items:center;justify-content:center;">
                            @php
                                $ua = $session->user_agent ?? '';
                                $icon = match(true) {
                                    str_contains($ua, 'Mobile') || str_contains($ua, 'Android') || str_contains($ua, 'iPhone') => 'fa-mobile-alt',
                                    default => 'fa-desktop',
                                };
                            @endphp
                            <i class="fas {{ $icon }}" style="color:#7c3aed;font-size:.85rem;"></i>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:.78rem;font-weight:700;color:var(--ax-text,#1e293b);display:flex;align-items:center;flex-wrap:wrap;gap:4px;">
                                {{ $session->deviceName() }}
                                @if($session->is_current)
                                    <span style="display:inline-flex;align-items:center;gap:3px;padding:1px 7px;border-radius:20px;font-size:.63rem;font-weight:700;background:rgba(22,163,74,.1);color:#16a34a;border:1px solid rgba(22,163,74,.2);">Esta sesión</span>
                                @endif
                            </div>
                            <div style="font-size:.7rem;color:var(--ax-text-2,#64748b);margin-top:2px;">
                                <i class="fas fa-map-marker-alt" style="width:12px;opacity:.6;"></i> {{ $session->ip_address ?? 'IP desconocida' }}
                                &nbsp;·&nbsp;
                                <i class="fas fa-clock" style="width:12px;opacity:.6;"></i>
                                {{ $session->last_active_at ? $session->last_active_at->diffForHumans() : 'Sin actividad' }}
                            </div>
                        </div>
                        @if(!$session->is_current)
                            <form method="POST" action="{{ route('security.sessions.revoke', $session->id) }}" style="flex-shrink:0;margin-left:8px;">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        style="display:inline-flex;align-items:center;padding:5px 9px;border-radius:20px;background:transparent;color:#dc2626;font-size:.72rem;border:1.5px solid rgba(220,38,38,.25);cursor:pointer;transition:all .15s;"
                                        onmouseover="this.style.background='rgba(220,38,38,.07)'"
                                        onmouseout="this.style.background='transparent'"
                                        onclick="return confirm('¿Cerrar esta sesión remota?')"
                                        title="Cerrar sesión">
                                    <i class="fas fa-sign-out-alt"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div style="padding:32px;text-align:center;color:var(--ax-text-2,#64748b);">
                        <i class="fas fa-desktop fa-2x d-block mb-2" style="opacity:.2;"></i>
                        <span style="font-size:.78rem;">No hay sesiones registradas.</span>
                    </div>
                @endforelse

                @if($sessions->where('is_current', false)->count() > 0)
                    <div style="padding:10px 16px;border-top:1px solid var(--ax-border,#e5e7eb);background:var(--ax-surface-2,#f8fafc);">
                        <form method="POST" action="{{ route('security.sessions.revoke-all') }}">
                            @csrf
                            <button type="submit"
                                    style="display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:20px;background:transparent;color:#dc2626;font-size:.72rem;font-weight:600;border:1.5px solid rgba(220,38,38,.25);cursor:pointer;transition:all .15s;"
                                    onmouseover="this.style.background='rgba(220,38,38,.07)'"
                                    onmouseout="this.style.background='transparent'"
                                    onclick="return confirm('¿Cerrar TODAS las otras sesiones? Esta sesión se mantiene activa.')">
                                <i class="fas fa-power-off"></i>
                                Cerrar todas las otras sesiones ({{ $sessions->where('is_current', false)->count() }})
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        {{-- ■ Actividad Reciente ── --}}
        <div id="activity" style="background:var(--ax-surface,#fff);border:1px solid var(--ax-border,#e5e7eb);border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.06);overflow:hidden;margin-bottom:1.2rem;border-left:3px solid #16a34a;">
            <div style="padding:11px 16px;border-bottom:1px solid var(--ax-border,#e5e7eb);background:var(--ax-surface-2,#f8fafc);">
                <span style="font-size:.82rem;font-weight:700;color:var(--ax-text,#1e293b);display:flex;align-items:center;gap:7px;">
                    <i class="fas fa-history" style="color:#16a34a;"></i> Actividad Reciente de Seguridad
                </span>
            </div>
            <div>
                @forelse($recentActivity as $log)
                    @php
                        $icon = match(true) {
                            str_contains($log->description, '2FA activado')    => ['fa-shield-alt',   '#16a34a'],
                            str_contains($log->description, '2FA desactivado') => ['fa-shield-alt',   '#dc2626'],
                            str_contains($log->description, 'verificado')      => ['fa-check-circle', '#00b4d8'],
                            str_contains($log->description, 'revocad')         => ['fa-sign-out-alt', '#d97706'],
                            str_contains($log->description, 'recuperación')    => ['fa-key',          '#d97706'],
                            default                                             => ['fa-info-circle',  '#64748b'],
                        };
                    @endphp
                    <div style="display:flex;align-items:flex-start;padding:10px 16px;{{ !$loop->last ? 'border-bottom:1px solid var(--ax-border,#e5e7eb);' : '' }}">
                        <div style="width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.04);flex-shrink:0;margin-right:10px;margin-top:1px;">
                            <i class="fas {{ $icon[0] }}" style="font-size:.75rem;color:{{ $icon[1] }};"></i>
                        </div>
                        <div style="flex:1;">
                            <div style="font-size:.78rem;font-weight:600;color:var(--ax-text,#1e293b);">{{ $log->description }}</div>
                            <div style="font-size:.68rem;color:var(--ax-text-2,#64748b);margin-top:2px;">
                                {{ $log->created_at->format('d/m/Y H:i') }} · {{ $log->created_at->diffForHumans() }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="padding:32px;text-align:center;color:var(--ax-text-2,#64748b);">
                        <i class="fas fa-history fa-2x d-block mb-2" style="opacity:.2;"></i>
                        <span style="font-size:.78rem;">Sin actividad registrada aún.</span>
                    </div>
                @endforelse
            </div>
        </div>

    </div>

    {{-- ── COLUMNA DERECHA ── --}}
    <div class="col-lg-4">

        {{-- ■ Resumen de seguridad ── --}}
        <div style="background:var(--ax-surface,#fff);border:1px solid var(--ax-border,#e5e7eb);border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.06);overflow:hidden;margin-bottom:1.2rem;">
            <div style="padding:12px 16px;background:var(--ax-bg,#0d1b2a);border-radius:11px 11px 0 0;">
                <span style="font-size:.82rem;font-weight:700;color:#fff;display:flex;align-items:center;gap:7px;">
                    <i class="fas fa-list-check" style="color:var(--ax-p,#00b4d8);"></i> Resumen
                </span>
            </div>
            <div>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 16px;border-bottom:1px solid var(--ax-border,#e5e7eb);">
                    <span style="font-size:.76rem;color:var(--ax-text,#1e293b);display:flex;align-items:center;gap:6px;"><i class="fas fa-mobile-alt" style="opacity:.5;width:14px;"></i> 2FA</span>
                    @if($user->hasTwoFactorEnabled())
                        <span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:20px;font-size:.65rem;font-weight:700;background:rgba(22,163,74,.1);color:#16a34a;border:1px solid rgba(22,163,74,.2);">Activo</span>
                    @else
                        <span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:20px;font-size:.65rem;font-weight:700;background:rgba(220,38,38,.1);color:#dc2626;border:1px solid rgba(220,38,38,.2);">Inactivo</span>
                    @endif
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 16px;border-bottom:1px solid var(--ax-border,#e5e7eb);">
                    <span style="font-size:.76rem;color:var(--ax-text,#1e293b);display:flex;align-items:center;gap:6px;"><i class="fas fa-key" style="opacity:.5;width:14px;"></i> Contraseña</span>
                    @if($user->passwordExpired(90))
                        <span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:20px;font-size:.65rem;font-weight:700;background:rgba(217,119,6,.1);color:#d97706;border:1px solid rgba(217,119,6,.2);">Expirada</span>
                    @else
                        <span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:20px;font-size:.65rem;font-weight:700;background:rgba(22,163,74,.1);color:#16a34a;border:1px solid rgba(22,163,74,.2);">Al día</span>
                    @endif
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 16px;border-bottom:1px solid var(--ax-border,#e5e7eb);">
                    <span style="font-size:.76rem;color:var(--ax-text,#1e293b);display:flex;align-items:center;gap:6px;"><i class="fas fa-life-ring" style="opacity:.5;width:14px;"></i> Cód. recuperación</span>
                    @php $codesCount = count($user->twoFactorRecoveryCodes()) @endphp
                    @if($user->hasTwoFactorEnabled())
                        @if($codesCount > 0)
                            <span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:20px;font-size:.65rem;font-weight:700;background:rgba(22,163,74,.1);color:#16a34a;border:1px solid rgba(22,163,74,.2);">{{ $codesCount }} disp.</span>
                        @else
                            <span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:20px;font-size:.65rem;font-weight:700;background:rgba(220,38,38,.1);color:#dc2626;border:1px solid rgba(220,38,38,.2);">Sin códigos</span>
                        @endif
                    @else
                        <span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:20px;font-size:.65rem;font-weight:700;background:rgba(100,116,139,.08);color:#64748b;border:1px solid rgba(100,116,139,.15);">N/A</span>
                    @endif
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 16px;">
                    <span style="font-size:.76rem;color:var(--ax-text,#1e293b);display:flex;align-items:center;gap:6px;"><i class="fas fa-desktop" style="opacity:.5;width:14px;"></i> Sesiones activas</span>
                    <span style="display:inline-flex;align-items:center;padding:2px 9px;border-radius:20px;font-size:.65rem;font-weight:700;background:{{ $sessions->count() > 2 ? 'rgba(217,119,6,.1)' : 'rgba(0,180,216,.1)' }};color:{{ $sessions->count() > 2 ? '#d97706' : '#00b4d8' }};border:1px solid {{ $sessions->count() > 2 ? 'rgba(217,119,6,.2)' : 'rgba(0,180,216,.2)' }};">{{ $sessions->count() }}</span>
                </div>
            </div>
        </div>

        {{-- ■ Navegación rápida ── --}}
        <div style="background:var(--ax-surface,#fff);border:1px solid var(--ax-border,#e5e7eb);border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.06);overflow:hidden;margin-bottom:1.2rem;">
            <div style="padding:11px 16px;border-bottom:1px solid var(--ax-border,#e5e7eb);background:var(--ax-surface-2,#f8fafc);">
                <span style="font-size:.82rem;font-weight:700;color:var(--ax-text,#1e293b);display:flex;align-items:center;gap:7px;">
                    <i class="fas fa-link" style="opacity:.5;"></i> Navegación
                </span>
            </div>
            @foreach([
                ['#2fa',      'fa-mobile-alt', '#dc2626',             'Dos Factores (2FA)'],
                ['#password', 'fa-key',        'var(--ax-p,#00b4d8)', 'Contraseña'],
                ['#sessions', 'fa-desktop',    '#7c3aed',             'Sesiones activas'],
                ['#activity', 'fa-history',    '#16a34a',             'Actividad reciente'],
            ] as [$anchor, $ico, $color, $label])
            <a href="{{ $anchor }}"
               style="display:flex;align-items:center;gap:9px;padding:9px 16px;{{ !$loop->last ? 'border-bottom:1px solid var(--ax-border,#e5e7eb);' : '' }}text-decoration:none;color:var(--ax-text,#1e293b);font-size:.78rem;font-weight:600;transition:background .12s;"
               onmouseover="this.style.background='var(--ax-surface-2,#f8fafc)'"
               onmouseout="this.style.background='transparent'">
                <i class="fas {{ $ico }}" style="color:{{ $color }};width:14px;"></i>
                <span>{{ $label }}</span>
                <i class="fas fa-chevron-right ml-auto" style="font-size:.6rem;opacity:.3;"></i>
            </a>
            @endforeach
        </div>

        {{-- ■ Buenas prácticas ── --}}
        <div style="background:var(--ax-surface,#fff);border:1px solid var(--ax-border,#e5e7eb);border-top:3px solid var(--ax-p,#00b4d8);border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.06);overflow:hidden;margin-bottom:1.2rem;">
            <div style="padding:11px 16px;border-bottom:1px solid var(--ax-border,#e5e7eb);background:var(--ax-surface-2,#f8fafc);">
                <span style="font-size:.82rem;font-weight:700;color:var(--ax-text,#1e293b);display:flex;align-items:center;gap:7px;">
                    <i class="fas fa-lightbulb" style="color:var(--ax-p,#00b4d8);"></i> Buenas prácticas
                </span>
            </div>
            <div style="padding:12px 16px;">
                <ul style="margin:0;padding-left:16px;font-size:.76rem;line-height:1.9;color:var(--ax-text-2,#64748b);">
                    <li>Activa <strong>2FA</strong> para proteger tu cuenta con un segundo factor.</li>
                    <li>Cambia tu contraseña cada <strong>90 días</strong>.</li>
                    <li>Guarda tus <strong>códigos de recuperación</strong> en un lugar seguro (fuera del sistema).</li>
                    <li>Revisa las <strong>sesiones activas</strong> regularmente y cierra las que no reconozcas.</li>
                    <li>Nunca compartas tu código TOTP con nadie.</li>
                </ul>
            </div>
        </div>

    </div>
</div>

@stop

@section('css')
@include('partials.hub-css')
@stop

@section('js')
<script>
// Auto-dismiss flash alerts after 8s
setTimeout(function() {
    document.querySelectorAll('.alert-success, .alert-info').forEach(function(el) {
        if (el.classList.contains('alert-dismissible')) {
            el.style.transition = 'opacity 0.5s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 500);
        }
    });
}, 8000);
</script>
@stop
