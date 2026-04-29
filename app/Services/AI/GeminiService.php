<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fallback de IA usando Google Gemini.
 *
 * SE USA SOLO CUANDO:
 *   a) No hay API key de Anthropic, O
 *   b) El loop tool-use de Anthropic falla.
 *
 * RESTRICCIONES DE SEGURIDAD:
 *   - NUNCA enviar datos reales de BD (códigos de activos, nombres, seriales).
 *   - NUNCA enviar para lógica crítica (asignaciones, devoluciones, aprobaciones).
 *   - Solo para preguntas de navegación, ayuda y consultas no resueltas por tools.
 *   - El mensaje se sanea antes de enviarse: se eliminan códigos y patrones PII.
 *
 * CONFIGURACIÓN (.env):
 *   GEMINI_API_KEY=your_key
 *   GEMINI_MODEL=gemini-2.0-flash   # opcional, default: gemini-2.0-flash
 */
class GeminiService
{
    private const API_BASE    = 'https://generativelanguage.googleapis.com/v1beta/models';
    private const DEFAULT_MDL = 'gemini-2.0-flash';
    private const MAX_TOKENS  = 512;
    private const TIMEOUT     = 20;

    // Patrones a eliminar antes de enviar a Gemini (PII / identificadores internos)
    private const STRIP_PATTERNS = [
        '/\b(TI|OTRO)-[A-Z]{2,8}-\d{3,8}\b/i',  // códigos internos
        '/\b\d{6,12}\b/',                          // números largos (docs, seriales)
        '/[\w.+-]+@[\w-]+\.[a-z]{2,}/i',          // emails
        '/\b(?:CC|NIT|RUT|DNI)\s*[\d.-]+\b/i',   // documentos
    ];

    public function isConfigured(): bool
    {
        return !empty(config('services.gemini.key'));
    }

    /**
     * Envía una pregunta a Gemini. Devuelve la respuesta como string.
     * En caso de error retorna null (el caller usa fallback demo).
     */
    public function ask(string $userMessage, string $systemContext): ?string
    {
        $apiKey = config('services.gemini.key');
        if (empty($apiKey)) return null;

        $model    = config('services.gemini.model', self::DEFAULT_MDL);
        $endpoint = self::API_BASE . "/{$model}:generateContent?key={$apiKey}";

        $sanitized = $this->sanitize($userMessage);

        $body = [
            'systemInstruction' => [
                'parts' => [['text' => $systemContext]],
            ],
            'contents' => [
                ['parts' => [['text' => $sanitized]]],
            ],
            'generationConfig' => [
                'maxOutputTokens' => self::MAX_TOKENS,
                'temperature'     => 0.3,
            ],
        ];

        try {
            $response = Http::timeout(self::TIMEOUT)->post($endpoint, $body);

            if (!$response->successful()) {
                Log::warning('[AXI][Gemini] HTTP error', [
                    'status' => $response->status(),
                    'body'   => substr($response->body(), 0, 400),
                ]);
                return null;
            }

            $text = $response->json('candidates.0.content.parts.0.text', '');
            return trim((string) $text) ?: null;

        } catch (\Throwable $e) {
            Log::error('[AXI][Gemini] exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Elimina patrones PII e identificadores internos antes de enviar.
     * Reemplaza con placeholders para que el texto sea coherente.
     */
    public function sanitize(string $text): string
    {
        $text = preg_replace(self::STRIP_PATTERNS[0], '[CÓDIGO]', $text)  ?? $text;
        $text = preg_replace(self::STRIP_PATTERNS[1], '[NUM]',    $text)  ?? $text;
        $text = preg_replace(self::STRIP_PATTERNS[2], '[EMAIL]',  $text)  ?? $text;
        $text = preg_replace(self::STRIP_PATTERNS[3], '[DOC]',    $text)  ?? $text;

        // Remover caracteres de control
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? $text;
    }
}
