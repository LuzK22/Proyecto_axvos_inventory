<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Registro publico DESHABILITADO por diseno (ver routes/auth.php).
 *
 * AXVOS Inventory es un sistema interno. Los usuarios se crean exclusivamente
 * desde el panel admin a traves de UserController, que:
 *   - valida con FormRequest (StoreUserRequest)
 *   - asigna rol + guard + sucursal
 *   - verifica pivot model_has_roles dentro de transaccion
 *   - limpia cache de permisos Spatie
 *
 * Este controller se deja como defensa en profundidad: si alguien reactiva
 * las rutas de Breeze sin implementar el flujo de asignacion de rol, las
 * llamadas fallan de forma ruidosa en lugar de crear cuentas huerfanas.
 */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        abort(404, 'Registro publico no disponible. Contacta al administrador.');
    }

    public function store(Request $request): RedirectResponse
    {
        abort(403, 'Registro publico no disponible. Los usuarios se crean desde el panel admin.');
    }
}
