<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirige al perfil si la contraseña del usuario lleva más de 90 días
 * sin actualizarse.
 *
 * Bypass automático para las rutas de cambio de contraseña, perfil,
 * logout, 2FA y consentimiento — evita bucles de redirección.
 */
class CheckPasswordExpiry
{
    private const EXPIRY_DAYS = 90;

    private const BYPASS_ROUTES = [
        'profile.*',
        'password.*',
        'password.update',
        'logout',
        '2fa.*',
        'consent.*',
        'security.*',
        'verification.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->passwordExpired(self::EXPIRY_DAYS)) {
            foreach (self::BYPASS_ROUTES as $pattern) {
                if ($request->routeIs($pattern)) {
                    return $next($request);
                }
            }

            return redirect()->route('profile.edit')
                ->with('warning', 'Tu contraseña tiene más de ' . self::EXPIRY_DAYS . ' días sin actualizarse. Por favor, cámbiala para continuar.');
        }

        return $next($request);
    }
}
