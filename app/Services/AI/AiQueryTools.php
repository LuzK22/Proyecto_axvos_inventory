<?php

namespace App\Services\AI;

use App\Models\Acta;
use App\Models\Asset;
use App\Models\AssetEvent;
use App\Models\Assignment;
use App\Models\AssignmentAsset;
use App\Models\Collaborator;
use App\Models\DeletionRequest;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Tools whitelisted que AXI puede invocar.
 *
 * PRINCIPIOS:
 *  - Cada tool verifica permisos Spatie ANTES de consultar.
 *  - Solo lectura. NUNCA escribir a BD desde aquí.
 *  - MAX_ROWS aplicado en todas las listas.
 *  - Separación estricta TI / OTRO: nunca mezclar datos de dominio sin permiso.
 *
 * METADATOS de permisos en definitions():
 *  - _abilities:     TODOS requeridos (AND)
 *  - _abilities_any: AL MENOS UNO requerido (OR) — para tools multi-dominio
 */
class AiQueryTools
{
    public const MAX_ROWS = 20;

    // ── Definiciones visibles para el usuario ────────────────────────────────

    public function definitions(User $user): array
    {
        return array_values(array_filter($this->allDefinitions(), fn($d) => $this->canAccess($d, $user)));
    }

    public function canExecute(string $toolName, User $user): bool
    {
        $def = collect($this->allDefinitions())->firstWhere('name', $toolName);
        return $def !== null && $this->canAccess($def, $user);
    }

    private function canAccess(array $def, User $user): bool
    {
        foreach ((array) ($def['_abilities'] ?? []) as $a) {
            if (!$user->can($a)) return false;
        }
        $any = (array) ($def['_abilities_any'] ?? []);
        if (!empty($any) && !collect($any)->contains(fn($a) => $user->can($a))) return false;
        return true;
    }

    // ── Dispatcher ───────────────────────────────────────────────────────────

    public function execute(string $name, array $input, User $user): string
    {
        $def = collect($this->allDefinitions())->firstWhere('name', $name);
        if (!$def) throw new RuntimeException("Tool desconocida: {$name}");
        if (!$this->canAccess($def, $user)) {
            throw new RuntimeException("Sin permiso para usar la tool '{$name}'.");
        }

        Log::info('[AXI] tool_use', ['user_id' => $user->id, 'tool' => $name, 'input' => $input]);

        return match ($name) {
            'inventory_summary'   => $this->inventorySummary(),
            'find_asset'          => $this->findAsset($input, $user),
            'collaborator_assets' => $this->collaboratorAssets($input, $user),
            'overdue_loans'       => $this->overdueLoans($user),
            'pending_actas'       => $this->pendingActas($user),
            'assignments_summary' => $this->assignmentsSummary($input, $user),
            'loans_summary'       => $this->loansSummary($input, $user),
            'bajas_summary'       => $this->bajasSummary($input, $user),
            'asset_events'        => $this->assetEvents($input, $user),
            'report_summary'      => $this->reportSummary($input, $user),
            default               => throw new RuntimeException("Tool no implementada: {$name}"),
        };
    }

    // ── Definiciones completas ────────────────────────────────────────────────

    private function allDefinitions(): array
    {
        return [
            [
                'name'         => 'inventory_summary',
                'description'  => 'Resumen global del inventario: totales TI y Otros Activos, disponibles, asignaciones activas, préstamos y colaboradores. Úsalo para preguntas como "¿cuántos activos hay?" o "resumen del inventario".',
                'input_schema' => ['type' => 'object', 'properties' => new \stdClass()],
                '_abilities'   => [],
            ],
            [
                'name'         => 'find_asset',
                'description'  => 'Busca un activo por código interno (ej. TI-POR-00001 o OTRO-SIL-00001), etiqueta física o número de serie. Devuelve estado, ubicación y titular actual.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'identifier' => ['type' => 'string', 'description' => 'Código interno, asset_tag o serial del activo.'],
                    ],
                    'required'   => ['identifier'],
                ],
                '_abilities_any' => ['tech.assets.view', 'assets.view'],
            ],
            [
                'name'         => 'collaborator_assets',
                'description'  => 'Lista activos asignados a un colaborador. Busca por nombre parcial. Muestra TI y Otros según los permisos del usuario.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Nombre (parcial) del colaborador.'],
                    ],
                    'required'   => ['query'],
                ],
                '_abilities' => ['collaborators.view'],
            ],
            [
                'name'         => 'overdue_loans',
                'description'  => 'Lista préstamos vencidos (no devueltos después de la fecha acordada).',
                'input_schema' => ['type' => 'object', 'properties' => new \stdClass()],
                '_abilities_any' => ['tech.history.view', 'assets.history.view'],
            ],
            [
                'name'         => 'pending_actas',
                'description'  => 'Número de actas (entrega o devolución) pendientes de firma.',
                'input_schema' => ['type' => 'object', 'properties' => new \stdClass()],
                '_abilities'   => ['audit.view'],
            ],
            [
                'name'         => 'assignments_summary',
                'description'  => 'Resumen de asignaciones activas, opcionalmente filtrado por dominio (TI u OTRO). Incluye total y últimas 5 asignaciones.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'domain' => ['type' => 'string', 'enum' => ['TI', 'OTRO', 'general'], 'description' => 'Dominio a consultar.'],
                    ],
                ],
                '_abilities_any' => ['tech.assets.assign', 'assets.assign'],
            ],
            [
                'name'         => 'loans_summary',
                'description'  => 'Conteo de préstamos por estado (activo, vencido, devuelto), filtrable por dominio TI u OTRO.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'domain' => ['type' => 'string', 'enum' => ['TI', 'OTRO', 'general'], 'description' => 'Dominio a consultar.'],
                    ],
                ],
                '_abilities_any' => ['tech.history.view', 'assets.history.view'],
            ],
            [
                'name'         => 'bajas_summary',
                'description'  => 'Conteo de solicitudes de baja pendientes, aprobadas y rechazadas, filtrable por dominio.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'domain' => ['type' => 'string', 'enum' => ['TI', 'OTRO', 'general'], 'description' => 'Dominio a consultar.'],
                    ],
                ],
                '_abilities_any' => ['tech.assets.disposal.view', 'assets.disposal.view'],
            ],
            [
                'name'         => 'asset_events',
                'description'  => 'Historial de movimientos de un activo específico (asignaciones, devoluciones, cambios de estado).',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'identifier' => ['type' => 'string', 'description' => 'Código interno, tag o serial del activo.'],
                    ],
                    'required'   => ['identifier'],
                ],
                '_abilities_any' => ['audit.view', 'tech.history.view', 'assets.history.view'],
            ],
            [
                'name'         => 'report_summary',
                'description'  => 'Reporte de activos agrupados por estado, sucursal o tipo, filtrable por dominio TI u OTRO.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'domain'   => ['type' => 'string', 'enum' => ['TI', 'OTRO', 'general'], 'description' => 'Dominio del reporte.'],
                        'group_by' => ['type' => 'string', 'enum' => ['status', 'branch', 'category'], 'description' => 'Agrupación.'],
                    ],
                ],
                '_abilities_any' => ['reports.view', 'reports.global', 'tech.reports.view', 'assets.reports.view'],
            ],
        ];
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // IMPLEMENTACIONES
    // ═══════════════════════════════════════════════════════════════════════════

    private function inventorySummary(): string
    {
        return json_encode([
            'total_ti'             => Asset::whereHas('type', fn($q) => $q->where('category', 'TI'))->count(),
            'total_otro'           => Asset::whereHas('type', fn($q) => $q->where('category', 'OTRO'))->count(),
            'disponibles_ti'       => Asset::whereHas('type', fn($q) => $q->where('category', 'TI'))
                                           ->whereHas('status', fn($q) => $q->where('name', 'Disponible'))->count(),
            'disponibles_otro'     => Asset::whereHas('type', fn($q) => $q->where('category', 'OTRO'))
                                           ->whereHas('status', fn($q) => $q->where('name', 'Disponible'))->count(),
            'asignaciones_activas' => Assignment::where('status', 'activa')->count(),
            'prestamos_activos'    => Loan::where('status', 'activo')->count(),
            'prestamos_vencidos'   => Loan::where('status', 'vencido')->count(),
            'colaboradores'        => Collaborator::where('active', true)->count(),
        ], JSON_UNESCAPED_UNICODE);
    }

    private function findAsset(array $input, User $user): string
    {
        $id = trim((string) ($input['identifier'] ?? ''));
        if ($id === '') return json_encode(['error' => 'identifier requerido.']);

        $asset = Asset::with(['type', 'status', 'branch'])
            ->where(fn($q) => $q->where('internal_code', $id)->orWhere('asset_tag', $id)->orWhere('serial', $id))
            ->first();

        if (!$asset) return json_encode(['found' => false, 'identifier' => $id]);

        // Permiso por categoría — no mezclar dominios
        $req = $asset->type?->category === 'TI' ? 'tech.assets.view' : 'assets.view';
        if (!$user->can($req)) {
            return json_encode(['error' => 'Sin permiso para ver activos de categoría ' . ($asset->type?->category ?? '?') . '.']);
        }

        $pivot = AssignmentAsset::with('assignment.collaborator', 'assignment.area')
            ->where('asset_id', $asset->id)->whereNull('returned_at')
            ->latest('assigned_at')->first();

        $holder = null;
        if ($pivot?->assignment) {
            $a      = $pivot->assignment;
            $holder = $a->collaborator?->full_name ?? ($a->area ? 'Área: ' . $a->area->name : null);
        }

        return json_encode([
            'found'          => true,
            'internal_code'  => $asset->internal_code,
            'asset_tag'      => $asset->asset_tag,
            'domain'         => $asset->type?->category,
            'type'           => $asset->type?->name,
            'brand_model'    => trim(($asset->brand ?? '') . ' ' . ($asset->model ?? '')),
            'status'         => $asset->status?->name,
            'branch'         => $asset->branch?->name,
            'current_holder' => $holder,
        ], JSON_UNESCAPED_UNICODE);
    }

    private function collaboratorAssets(array $input, User $user): string
    {
        $q = trim((string) ($input['query'] ?? ''));
        if ($q === '') return json_encode(['error' => 'query requerido.']);

        $collabs = Collaborator::where('active', true)
            ->where(function ($sq) use ($q) {
                $sq->where('full_name', 'like', "%{$q}%");
                $hash = method_exists(Collaborator::class, 'computeDocumentHash')
                    ? Collaborator::computeDocumentHash($q) : null;
                if ($hash) $sq->orWhere('document_hash', $hash);
            })
            ->limit(5)
            ->get();

        if ($collabs->isEmpty()) return json_encode(['matches' => []]);

        $canTI   = $user->can('tech.assets.view');
        $canOTRO = $user->can('assets.view');

        $result = $collabs->map(function ($c) use ($canTI, $canOTRO) {
            $assets = AssignmentAsset::with('asset.type', 'asset.status')
                ->whereNull('returned_at')
                ->whereHas('assignment', fn($sq) => $sq->where('collaborator_id', $c->id))
                ->limit(self::MAX_ROWS)->get()
                ->filter(function ($aa) use ($canTI, $canOTRO) {
                    $cat = $aa->asset?->type?->category;
                    return ($cat === 'TI' && $canTI) || ($cat === 'OTRO' && $canOTRO);
                })
                ->map(fn($aa) => [
                    'internal_code' => $aa->asset?->internal_code,
                    'domain'        => $aa->asset?->type?->category,
                    'type'          => $aa->asset?->type?->name,
                    'status'        => $aa->asset?->status?->name,
                ])->values();

            return ['id' => $c->id, 'full_name' => $c->full_name, 'position' => $c->position, 'assets' => $assets];
        });

        return json_encode(['matches' => $result], JSON_UNESCAPED_UNICODE);
    }

    private function overdueLoans(User $user): string
    {
        $canTI   = $user->can('tech.history.view');
        $canOTRO = $user->can('assets.history.view');

        $q = Loan::with('asset.type', 'collaborator')->where('status', 'vencido');

        if ($canTI && !$canOTRO) {
            $q->whereHas('asset.type', fn($t) => $t->where('category', 'TI'));
        } elseif (!$canTI && $canOTRO) {
            $q->whereHas('asset.type', fn($t) => $t->where('category', 'OTRO'));
        }

        $items = $q->limit(self::MAX_ROWS)->get()->map(fn($l) => [
            'asset_code'   => $l->asset?->internal_code,
            'domain'       => $l->asset?->type?->category,
            'collaborator' => $l->collaborator?->full_name,
            'due_date'     => optional($l->end_date)->format('Y-m-d'),
        ]);

        return json_encode(['count' => $items->count(), 'items' => $items], JSON_UNESCAPED_UNICODE);
    }

    private function pendingActas(User $user): string
    {
        // audit.view ya verificado por definitions()
        $count = Acta::whereIn('status', [
            Acta::STATUS_BORRADOR,
            Acta::STATUS_ENVIADA,
            Acta::STATUS_FIRMADA_COLABORADOR,
            Acta::STATUS_FIRMADA_RESPONSABLE,
        ])->count();
        return json_encode(['pending' => $count]);
    }

    private function assignmentsSummary(array $input, User $user): string
    {
        $domain  = $input['domain'] ?? 'general';
        $canTI   = $user->can('tech.assets.assign');
        $canOTRO = $user->can('assets.assign');

        // Verificar permiso por dominio explícito
        if ($domain === 'TI' && !$canTI) return json_encode(['error' => 'Sin permiso para asignaciones TI.']);
        if ($domain === 'OTRO' && !$canOTRO) return json_encode(['error' => 'Sin permiso para asignaciones de Otros Activos.']);

        $q = Assignment::where('status', 'activa');

        if ($domain === 'TI') {
            $q->where('asset_category', 'TI');
        } elseif ($domain === 'OTRO') {
            $q->where('asset_category', 'OTRO');
        } else {
            // general: solo mostrar lo que puede ver
            if (!$canTI) $q->where('asset_category', 'OTRO');
            elseif (!$canOTRO) $q->where('asset_category', 'TI');
        }

        $total   = $q->count();
        $recents = (clone $q)->with('collaborator', 'area')
            ->orderByDesc('assignment_date')->limit(5)->get()
            ->map(fn($a) => [
                'destination' => $a->collaborator?->full_name ?? ($a->area?->name ?? '—'),
                'domain'      => $a->asset_category,
                'date'        => optional($a->assignment_date)->format('Y-m-d'),
            ]);

        return json_encode(['total_activas' => $total, 'domain' => $domain, 'recientes' => $recents], JSON_UNESCAPED_UNICODE);
    }

    private function loansSummary(array $input, User $user): string
    {
        $domain  = $input['domain'] ?? 'general';
        $canTI   = $user->can('tech.history.view');
        $canOTRO = $user->can('assets.history.view');

        if ($domain === 'TI' && !$canTI) return json_encode(['error' => 'Sin permiso para préstamos TI.']);
        if ($domain === 'OTRO' && !$canOTRO) return json_encode(['error' => 'Sin permiso para préstamos de Otros Activos.']);

        $q = Loan::query();
        if ($domain === 'TI' || ($domain === 'general' && $canTI && !$canOTRO)) {
            $q->whereHas('asset.type', fn($t) => $t->where('category', 'TI'));
        } elseif ($domain === 'OTRO' || ($domain === 'general' && !$canTI)) {
            $q->whereHas('asset.type', fn($t) => $t->where('category', 'OTRO'));
        }

        return json_encode([
            'activos'  => (clone $q)->where('status', 'activo')->count(),
            'vencidos' => (clone $q)->where('status', 'vencido')->count(),
            'cerrados' => (clone $q)->where('status', 'devuelto')->count(),
            'domain'   => $domain,
        ], JSON_UNESCAPED_UNICODE);
    }

    private function bajasSummary(array $input, User $user): string
    {
        $domain  = $input['domain'] ?? 'general';
        $canTI   = $user->can('tech.assets.disposal.view');
        $canOTRO = $user->can('assets.disposal.view');

        if ($domain === 'TI' && !$canTI) return json_encode(['error' => 'Sin permiso para bajas TI.']);
        if ($domain === 'OTRO' && !$canOTRO) return json_encode(['error' => 'Sin permiso para bajas de Otros Activos.']);

        $q = DeletionRequest::query();
        if ($domain === 'TI' || ($domain === 'general' && $canTI && !$canOTRO)) {
            $q->whereHas('asset.type', fn($t) => $t->where('category', 'TI'));
        } elseif ($domain === 'OTRO' || ($domain === 'general' && !$canTI)) {
            $q->whereHas('asset.type', fn($t) => $t->where('category', 'OTRO'));
        }

        return json_encode([
            'pendientes' => (clone $q)->where('status', DeletionRequest::STATUS_PENDING)->count(),
            'aprobadas'  => (clone $q)->where('status', DeletionRequest::STATUS_APPROVED)->count(),
            'rechazadas' => (clone $q)->where('status', DeletionRequest::STATUS_REJECTED)->count(),
            'domain'     => $domain,
        ], JSON_UNESCAPED_UNICODE);
    }

    private function assetEvents(array $input, User $user): string
    {
        $id = trim((string) ($input['identifier'] ?? ''));
        if ($id === '') return json_encode(['error' => 'identifier requerido.']);

        $asset = Asset::with('type')
            ->where(fn($q) => $q->where('internal_code', $id)->orWhere('asset_tag', $id)->orWhere('serial', $id))
            ->first();

        if (!$asset) return json_encode(['found' => false, 'identifier' => $id]);

        // Permiso por dominio del activo
        $domainPerm = $asset->type?->category === 'TI' ? 'tech.history.view' : 'assets.history.view';
        if (!$user->can($domainPerm) && !$user->can('audit.view')) {
            return json_encode(['error' => 'Sin permiso para ver el historial de este activo.']);
        }

        $events = AssetEvent::where('asset_id', $asset->id)
            ->orderByDesc('created_at')
            ->limit(self::MAX_ROWS)
            ->get()
            ->map(fn($e) => [
                'event'      => $e->event_type,
                'from'       => $e->from_status,
                'to'         => $e->to_status,
                'date'       => $e->created_at->format('Y-m-d H:i'),
            ]);

        return json_encode([
            'asset'  => $asset->internal_code,
            'domain' => $asset->type?->category,
            'events' => $events,
        ], JSON_UNESCAPED_UNICODE);
    }

    private function reportSummary(array $input, User $user): string
    {
        $domain  = $input['domain'] ?? 'general';
        $groupBy = in_array($input['group_by'] ?? 'status', ['status', 'branch', 'category'], true)
            ? ($input['group_by'] ?? 'status')
            : 'status';

        // Nivel de permiso de reporte por dominio
        $canGlobal = $user->can('reports.view') || $user->can('reports.global');
        $canTI     = $canGlobal || $user->can('tech.reports.view');
        $canOTRO   = $canGlobal || $user->can('assets.reports.view');

        if ($domain === 'TI' && !$canTI) return json_encode(['error' => 'Sin permiso para reportes TI.']);
        if ($domain === 'OTRO' && !$canOTRO) return json_encode(['error' => 'Sin permiso para reportes de Otros Activos.']);

        $q = DB::table('assets')
            ->join('asset_types', 'assets.asset_type_id', '=', 'asset_types.id')
            ->leftJoin('statuses', 'assets.status_id', '=', 'statuses.id')
            ->leftJoin('branches', 'assets.branch_id', '=', 'branches.id')
            ->whereNull('assets.deleted_at');

        if ($domain === 'TI') {
            $q->where('asset_types.category', 'TI');
        } elseif ($domain === 'OTRO') {
            $q->where('asset_types.category', 'OTRO');
        } elseif (!$canGlobal) {
            if ($canTI && !$canOTRO) $q->where('asset_types.category', 'TI');
            elseif (!$canTI && $canOTRO) $q->where('asset_types.category', 'OTRO');
        }

        $data = match ($groupBy) {
            'branch'   => $q->groupBy('branches.name')
                            ->select('branches.name as label', DB::raw('count(*) as total'))
                            ->orderByDesc('total')->limit(15)->get(),
            'category' => $q->groupBy('asset_types.category')
                            ->select('asset_types.category as label', DB::raw('count(*) as total'))
                            ->orderByDesc('total')->get(),
            default    => $q->groupBy('statuses.name')
                            ->select(DB::raw("COALESCE(statuses.name,'Sin estado') as label"), DB::raw('count(*) as total'))
                            ->orderByDesc('total')->limit(15)->get(),
        };

        return json_encode(['group_by' => $groupBy, 'domain' => $domain, 'data' => $data], JSON_UNESCAPED_UNICODE);
    }
}
