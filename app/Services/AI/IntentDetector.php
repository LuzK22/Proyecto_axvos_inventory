<?php

namespace App\Services\AI;

use App\Models\User;

/**
 * Detecta la intención del usuario a partir de palabras clave.
 * Retorna un IntentResult con domain, module, action, tool y confianza.
 *
 * PROPÓSITO: routing híbrido en AiService.
 *   - Confianza ≥ 0.75 → ejecutar tool directamente sin llamar al LLM.
 *   - Confianza < 0.75 → delegar al LLM (Anthropic / Gemini).
 *
 * NO hace queries a BD ni verifica permisos — eso lo hace AiQueryTools.
 */

// ─── Value object (readonly PHP 8.2) ──────────────────────────────────────────

readonly class IntentResult
{
    public function __construct(
        public string  $domain,      // 'TI' | 'OTRO' | 'general'
        public string  $module,      // assets|assignments|loans|bajas|actas|collaborators|reports|audit
        public string  $action,      // count|find|list|status|summary|unknown
        public float   $confidence,  // 0.0–1.0
        public ?string $tool,        // nombre de tool en AiQueryTools, o null
        public array   $params = [], // parámetros extraídos (e.g. identifier, query)
    ) {}

    public function isHighConfidence(): bool
    {
        return $this->confidence >= 0.75;
    }
}

// ─── Detector ─────────────────────────────────────────────────────────────────

class IntentDetector
{
    // Palabras que indican dominio TI.
    private const DOMAIN_TI = [
        'TI-', 'ti-', ' TI ', ' ti ', 'tecnología', 'tecnologia',
        'laptop', 'portátil', 'portatil', 'computador', 'computadora',
        'monitor', 'teclado', 'mouse', 'CPU', 'cpu', 'impresora',
        'escáner', 'escaner', 'servidor', 'switch', 'router', 'UPS',
        'activos ti', 'activo ti', 'equipos ti', 'equipo ti',
    ];

    // Palabras que indican dominio OTRO.
    private const DOMAIN_OTRO = [
        'OTRO-', 'otro-', 'otros activos', 'otro activo',
        'silla', 'escritorio', 'mueble', 'mobiliario', 'estante',
        'proyector', 'cámara', 'camara', 'teléfono', 'telefono',
        'celular', 'tablet', 'archivador', 'locker',
        'activos otros', 'activo otro',
    ];

    /**
     * Patrones por tool: keywords, módulo, acción.
     * El score por keyword es proporcional a su longitud (más específicas pesan más).
     */
    private const PATTERNS = [
        'inventory_summary' => [
            'keywords' => [
                'cuántos activos', 'cuantos activos', 'total activos', 'total de activos',
                'resumen del inventario', 'resumen inventario', 'inventario general',
                'activos disponibles', 'cuántos equipos', 'cuantos equipos', 'stock',
                'estado del inventario',
            ],
            'module' => 'assets',
            'action' => 'summary',
        ],
        'find_asset' => [
            'keywords' => [
                'TI-', 'OTRO-', 'código del activo', 'codigo del activo',
                'busca el activo', 'buscar activo', 'donde está el activo',
                'donde esta el activo', 'serial', 'número de serie',
                'quien tiene el activo', 'dónde está', 'donde esta',
            ],
            'module' => 'assets',
            'action' => 'find',
        ],
        'assignments_summary' => [
            'keywords' => [
                'asignaciones activas', 'total asignaciones', 'cuántas asignaciones',
                'cuantas asignaciones', 'activos asignados', 'resumen de asignaciones',
                'asignaciones de ti', 'asignaciones de otros',
            ],
            'module' => 'assignments',
            'action' => 'summary',
        ],
        'collaborator_assets' => [
            'keywords' => [
                'activos de', 'tiene asignado', 'qué tiene', 'que tiene',
                'activos del colaborador', 'equipos de', 'pertenece a',
                'asignado a', 'quien tiene asignado', 'busca al colaborador',
            ],
            'module' => 'collaborators',
            'action' => 'list',
        ],
        'loans_summary' => [
            'keywords' => [
                'préstamos activos', 'prestamos activos', 'cuántos préstamos',
                'cuantos prestamos', 'prestados', 'activos prestados',
                'resumen préstamos', 'resumen prestamos',
            ],
            'module' => 'loans',
            'action' => 'summary',
        ],
        'overdue_loans' => [
            'keywords' => [
                'préstamos vencidos', 'prestamos vencidos', 'vencidos', 'vencido',
                'por vencer', 'sin devolver', 'no devuelto', 'atrasado', 'atrasados',
                'plazo vencido',
            ],
            'module' => 'loans',
            'action' => 'list',
        ],
        'bajas_summary' => [
            'keywords' => [
                'solicitudes de baja', 'solicitud de baja', 'bajas pendientes',
                'dar de baja', 'retiro de activos', 'disposal', 'baja de activos',
                'activos de baja', 'pendiente de baja',
            ],
            'module' => 'bajas',
            'action' => 'summary',
        ],
        'pending_actas' => [
            'keywords' => [
                'actas pendientes', 'actas sin firmar', 'pendiente de firma',
                'firma pendiente', 'acta de entrega', 'acta de devolución',
                'acta de devolucion', 'cuántas actas', 'cuantas actas',
            ],
            'module' => 'actas',
            'action' => 'status',
        ],
        'asset_events' => [
            'keywords' => [
                'historial del activo', 'movimientos del activo', 'eventos del activo',
                'qué pasó con', 'que paso con', 'quién modificó', 'quien modifico',
                'historial de', 'cambios en el activo', 'auditoría del activo',
                'auditoria del activo',
            ],
            'module' => 'audit',
            'action' => 'list',
        ],
        'report_summary' => [
            'keywords' => [
                'reporte de activos', 'informe de activos', 'estadísticas',
                'estadisticas', 'distribución', 'distribucion', 'por sucursal',
                'por área', 'por area', 'activos por estado', 'reporte general',
                'informe general', 'resumen por',
            ],
            'module' => 'reports',
            'action' => 'summary',
        ],
    ];

    public function detect(string $message, User $user): IntentResult
    {
        $lower = mb_strtolower($message);

        $domain = $this->detectDomain($message, $lower);
        [$module, $action, $tool, $confidence] = $this->detectModuleAndTool($message, $lower);
        $params = $this->extractParams($message, $lower, $tool, $domain);

        return new IntentResult(
            domain:     $domain,
            module:     $module,
            action:     $action,
            confidence: $confidence,
            tool:       $tool,
            params:     $params,
        );
    }

    // ── Domain ────────────────────────────────────────────────────────────────

    private function detectDomain(string $message, string $lower): string
    {
        foreach (self::DOMAIN_OTRO as $kw) {
            if (str_contains($lower, mb_strtolower($kw))) return 'OTRO';
        }
        foreach (self::DOMAIN_TI as $kw) {
            if (str_contains($message, $kw) || str_contains($lower, mb_strtolower($kw))) return 'TI';
        }
        // Detect from code prefix
        if (preg_match('/\bOTRO-[A-Z]{2,6}-\d{3,6}\b/i', $message)) return 'OTRO';
        if (preg_match('/\bTI-[A-Z]{2,6}-\d{3,6}\b/i', $message)) return 'TI';

        return 'general';
    }

    // ── Module & Tool ─────────────────────────────────────────────────────────

    private function detectModuleAndTool(string $message, string $lower): array
    {
        $bestScore = 0;
        $bestKey   = null;

        foreach (self::PATTERNS as $toolName => $pattern) {
            $score = 0;
            foreach ($pattern['keywords'] as $kw) {
                if (str_contains($lower, mb_strtolower($kw))) {
                    // Weight: longer keyword = more specific = more points
                    $score += max(1, (int) (strlen($kw) / 6));
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestKey   = $toolName;
            }
        }

        if ($bestKey === null || $bestScore === 0) {
            return ['general', 'unknown', null, 0.0];
        }

        $p          = self::PATTERNS[$bestKey];
        $confidence = min(0.95, 0.30 + $bestScore * 0.15);

        return [$p['module'], $p['action'], $bestKey, $confidence];
    }

    // ── Param extraction ──────────────────────────────────────────────────────

    private function extractParams(string $message, string $lower, ?string $tool, string $domain): array
    {
        if ($tool === null) return [];

        // Asset code embedded in message
        if (in_array($tool, ['find_asset', 'asset_events'], true)) {
            if (preg_match('/\b((?:TI|OTRO)-[A-Z]{2,6}-\d{3,6})\b/i', $message, $m)) {
                return ['identifier' => strtoupper($m[1])];
            }
        }

        // Collaborator name/document after contextual prepositions
        if ($tool === 'collaborator_assets') {
            if (preg_match('/(?:de|tiene|para|asignado\s+a|equipos\s+de|activos\s+de)\s+([A-Za-záéíóúÁÉÍÓÚñÑ][A-Za-záéíóúÁÉÍÓÚñÑ\s]{2,39}?)(?:\?|\.|$)/u', $message, $m)) {
                return ['query' => trim($m[1])];
            }
        }

        // Domain param for multi-domain tools
        if (in_array($tool, ['assignments_summary', 'loans_summary', 'bajas_summary', 'report_summary'], true)) {
            return ['domain' => $domain];
        }

        return [];
    }
}
