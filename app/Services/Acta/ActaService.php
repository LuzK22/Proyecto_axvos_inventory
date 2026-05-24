<?php

namespace App\Services\Acta;

/**
 * Servicio de soporte para ActaController.
 *
 * Punto de extracción inicial del refactor del God-Class ActaController.
 * Por ahora aloja únicamente helpers puramente funcionales (sin estado,
 * sin dependencias de Eloquent ni de Storage) para minimizar riesgo de
 * regresión. La extracción del resto de la lógica (CRUD, OnlyOffice,
 * Sign, Export) se hará incrementalmente en sprints siguientes.
 */
class ActaService
{
    /**
     * Verifica un JWT HS256 emitido por ONLYOFFICE.
     * Devuelve true si la firma es válida y exp (si existe) no expiró.
     *
     * Extraído de ActaController::verifyOnlyOfficeJwt() — comportamiento idéntico.
     */
    public function verifyOnlyOfficeJwt(string $jwt, string $secret): bool
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return false;
        }
        [$h, $p, $s] = $parts;

        $expectedSig = hash_hmac('sha256', "{$h}.{$p}", $secret, true);
        $providedSig = base64_decode(strtr($s, '-_', '+/'), true);
        if ($providedSig === false || !hash_equals($expectedSig, $providedSig)) {
            return false;
        }

        $payload = json_decode(base64_decode(strtr($p, '-_', '+/')) ?: '', true);
        if (!is_array($payload)) {
            return false;
        }
        if (isset($payload['exp']) && is_numeric($payload['exp']) && time() > (int) $payload['exp']) {
            return false;
        }

        return true;
    }

    /**
     * Codifica un payload como JWT HS256 para ONLYOFFICE.
     *
     * Extraído de ActaController::encodeOnlyOfficeJwt() — comportamiento idéntico.
     */
    public function encodeOnlyOfficeJwt(array $payload, string $secret): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];

        $base64Url = function (string $data): string {
            return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
        };

        $headerPart = $base64Url(json_encode($header, JSON_UNESCAPED_SLASHES));
        $payloadPart = $base64Url(json_encode($payload, JSON_UNESCAPED_SLASHES));
        $signature = hash_hmac('sha256', "{$headerPart}.{$payloadPart}", $secret, true);
        $signaturePart = $base64Url($signature);

        return "{$headerPart}.{$payloadPart}.{$signaturePart}";
    }

    /**
     * Token HMAC interno para validar acceso a archivos OnlyOffice.
     *
     * Extraído de ActaController::generateOoToken() — comportamiento idéntico.
     */
    public function generateOoToken(int $actaId): string
    {
        return hash_hmac('sha256', 'oo:acta:' . $actaId, config('app.key'));
    }
}
