<?php

namespace App\Http\Controllers\Acta;

use App\Events\ActaStatusChanged;
use App\Http\Controllers\Controller;
use App\Models\Acta;
use App\Models\ActaSignature;
use App\Services\Acta\ActaService;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| ActaSignController
|--------------------------------------------------------------------------
| Controlador del flujo de firma público y autenticado de actas.
|
| - signPage / submitSign: firma pública vía token (rutas /sign/{token}).
| - signInternal: firma del usuario autenticado (gestor/responsable) desde
|   el sistema.
|
| Extraído de ActaController como parte del refactor para reducir el tamaño
| de dicho controlador. La lógica se mantiene idéntica.
*/
class ActaSignController extends Controller
{
    public function __construct(protected ActaService $actaService)
    {
    }

    /**
     * Muestra la página pública de firma con el token
     */
    public function signPage(string $token)
    {
        $signature = ActaSignature::where('token', $token)->firstOrFail();

        if ($signature->isSigned()) {
            return view('sign.acta_already_signed', compact('signature'));
        }

        if (!$signature->isTokenValid()) {
            return view('sign.acta_expired', compact('signature'));
        }

        $signature->load([
            'acta.assignment.collaborator',
            'acta.assignment.area',
            'acta.assignment.assignmentAssets.asset.type',
            'acta.generatedBy',
            'acta.signatures',
        ]);

        return view('sign.acta', compact('signature'));
    }

    /**
     * Guarda la firma enviada desde la página pública
     */
    public function submitSign(Request $request, string $token)
    {
        $signature = ActaSignature::where('token', $token)->firstOrFail();

        if ($signature->isSigned()) {
            return response()->json(['error' => 'Este enlace ya fue utilizado.'], 422);
        }

        if (!$signature->isTokenValid()) {
            return response()->json(['error' => 'El enlace ha expirado.'], 422);
        }

        // Sprint 1: validar tipo y formato data-URI de la firma; bloquear payloads >500KB.
        $request->validate([
            'signature_type' => 'required|in:drawn,image',
            'signature_data' => [
                'required',
                'string',
                'max:500000',
                'regex:/^data:image\/(png|jpeg);base64,/',
            ],
        ]);

        $signature->update([
            'signed_at'      => now(),
            'signature_type' => $request->signature_type,
            'signature_data' => $request->signature_data,
            'signed_ip'      => $request->ip(),
        ]);

        // Sprint 1: invalidar el token tras uso exitoso (defensa en profundidad
        // adicional al chequeo isSigned()). Un token consumido nunca debe poder
        // reutilizarse, incluso si la columna signed_at quedara nula por bug.
        $signature->update(['token_expires_at' => now()->subSecond()]);

        // Actualizar el estado del acta
        $signature->acta->load('signatures');
        $signature->acta->refreshStatus();

        return response()->json(['success' => true]);
    }

    /*
    |--------------------------------------------------------------------------
    | FIRMA INTERNA (usuario autenticado)
    |--------------------------------------------------------------------------
    */

    /**
     * El gestor/responsable firma directamente desde el sistema
     */
    public function signInternal(Request $request, Acta $acta)
    {
        $request->validate([
            'signature_type' => 'required|in:drawn,image',
            'signature_data' => 'required|string|max:500000',
        ]);

        // Buscar firma del responsable para este usuario
        $signature = $acta->signatures()
            ->where('signer_user_id', auth()->id())
            ->first();

        if (!$signature) {
            // También permitir si es el responsible sin user_id asignado
            $signature = $acta->signatures()
                ->where('signer_role', 'responsible')
                ->whereNull('signed_at')
                ->first();
        }

        if (!$signature) {
            return back()->with('error', 'No se encontró una firma pendiente para su usuario.');
        }

        if ($signature->isSigned()) {
            return back()->with('error', 'Usted ya firmó este acta.');
        }

        $signature->update([
            'signed_at'      => now(),
            'signature_type' => $request->signature_type,
            'signature_data' => $request->signature_data,
            'signed_ip'      => $request->ip(),
        ]);

        $acta->load('signatures');
        $acta->refreshStatus();
        $acta->refresh();

        // Despachar evento de firma si el estado cambió a un estado relevante
        if (in_array($acta->status, [
            Acta::STATUS_FIRMADA_COLABORADOR,
            Acta::STATUS_FIRMADA_RESPONSABLE,
            Acta::STATUS_COMPLETADA,
        ], true)) {
            event(new ActaStatusChanged($acta, $acta->status, auth()->id()));
        }

        return back()->with('success', 'Firma guardada correctamente.');
    }
}
