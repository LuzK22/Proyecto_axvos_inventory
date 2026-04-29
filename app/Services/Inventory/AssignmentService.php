<?php

namespace App\Services\Inventory;

use App\Models\Asset;
use App\Models\AssetEvent;
use App\Models\Assignment;
use App\Models\AssignmentAsset;
use App\Models\Status;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Logica compartida entre TI y OTRO para attach/detach de activos a una asignacion.
 *
 *  - Garantiza el lock pesimista (Phase 2) en una sola implementacion.
 *  - Hace inserts masivos de pivots y updates masivos de status (sin N+1).
 *  - Emite AssetEvent::log por activo de forma uniforme.
 *  - Lanza RuntimeException con mensaje en espanol cuando algo no procede;
 *    los controllers convierten esa excepcion en redirect()->withErrors().
 *
 *  Cualquier modulo nuevo (prestamos, mantenimientos masivos) puede reutilizar
 *  estos metodos en lugar de duplicar la maquinaria.
 */
class AssignmentService
{
    /**
     * Bloquea, valida y vincula activos a la asignacion. Idempotente NO:
     * llamarlo dos veces sobre los mismos asset ids reservados causara fallo
     * en el pre-check de disponibilidad (lo cual es correcto).
     *
     * @param  Assignment $assignment  Asignacion ya creada (con id).
     * @param  array      $assetIds    Ids de Asset a vincular.
     * @param  string     $expectedCategory 'TI' u 'OTRO'.
     * @return Collection<int, Asset>  Assets vinculados (con type y status frescos).
     *
     * @throws RuntimeException si: alguno no existe, no es de la categoria
     *         esperada, o no esta disponible.
     */
    public function attachAssets(
        Assignment $assignment,
        array $assetIds,
        string $expectedCategory,
    ): Collection {
        if (empty($assetIds)) {
            throw new RuntimeException('Debes seleccionar al menos un activo.');
        }

        return DB::transaction(function () use ($assignment, $assetIds, $expectedCategory) {
            $assets = Asset::with(['type', 'status'])
                ->whereIn('id', $assetIds)
                ->lockForUpdate()
                ->get();

            if ($assets->count() !== count(array_unique($assetIds))) {
                throw new RuntimeException('Uno o mas activos seleccionados ya no existen.');
            }

            // Validacion de categoria.
            $wrongCategory = $assets->filter(fn($a) => ($a->type?->category ?? null) !== $expectedCategory);
            if ($wrongCategory->isNotEmpty()) {
                $codes = $wrongCategory->pluck('internal_code')->implode(', ');
                throw new RuntimeException(
                    "Activos no pertenecen a la categoria {$expectedCategory}: {$codes}"
                );
            }

            // Validacion de disponibilidad. TI usa Asset::isAvailable() (status + sin pivot
            // activo). OTRO usa solo "no hay pivot activo" (puede estar en cualquier status).
            $assetIdsToCheck = $assets->pluck('id')->all();
            $alreadyAssigned = AssignmentAsset::whereIn('asset_id', $assetIdsToCheck)
                ->whereNull('returned_at')
                ->pluck('asset_id')
                ->all();

            if (!empty($alreadyAssigned)) {
                $codes = $assets->whereIn('id', $alreadyAssigned)->pluck('internal_code')->implode(', ');
                throw new RuntimeException("Activos ya asignados: {$codes}");
            }

            if ($expectedCategory === 'TI') {
                // Para TI ademas validamos que el status no sea Mantenimiento/Baja.
                $unavailable = $assets->filter(fn($a) => !$a->isAvailable());
                if ($unavailable->isNotEmpty()) {
                    $codes = $unavailable->pluck('internal_code')->implode(', ');
                    throw new RuntimeException("Activos no disponibles: {$codes}");
                }
            }

            // Insert masivo de pivots.
            $now = now();
            $rows = $assets->map(fn($a) => [
                'assignment_id' => $assignment->id,
                'asset_id'      => $a->id,
                'assigned_at'   => $now,
                'created_at'    => $now,
                'updated_at'    => $now,
            ])->all();
            AssignmentAsset::insert($rows);

            // Update masivo de status -> Asignado.
            $assignedStatus = Status::resolve('Asignado');
            if ($assignedStatus) {
                Asset::whereIn('id', $assetIdsToCheck)
                    ->update(['status_id' => $assignedStatus->id]);
            }

            // AssetEvent por activo (auditoria; 1 entrada por activo es lo correcto).
            foreach ($assets as $asset) {
                AssetEvent::log($asset, 'asignacion', $assignedStatus?->name ?? 'Asignado', [
                    'assignment_id'    => $assignment->id,
                    'collaborator_id'  => $assignment->collaborator_id,
                    'asset_category'   => $expectedCategory,
                    'destination_type' => $assignment->destination_type,
                ]);
            }

            return $assets;
        });
    }

    /**
     * Devuelve activos: marca pivots como returned_at, libera status a Disponible,
     * emite AssetEvent. Retorna ids de pivots procesados.
     *
     * Acepta DOS modos:
     *   - mode='asset_ids':   ids de Asset (TI usa este — viene del form de devolucion).
     *   - mode='pivot_ids':   ids de AssignmentAsset (OTRO usa este).
     *
     * @return array{pivots: Collection<int, AssignmentAsset>, asset_ids: array<int,int>}
     */
    public function releaseAssets(
        Assignment $assignment,
        array $ids,
        string $mode,
        ?string $notes,
        ?int $returnedByUserId,
    ): array {
        if (empty($ids)) {
            throw new RuntimeException('No se selecciono ningun activo a devolver.');
        }
        if (!in_array($mode, ['asset_ids', 'pivot_ids'], true)) {
            throw new RuntimeException("Modo invalido: {$mode}");
        }

        return DB::transaction(function () use ($assignment, $ids, $mode, $notes, $returnedByUserId) {
            $query = AssignmentAsset::with('asset')
                ->where('assignment_id', $assignment->id)
                ->whereNull('returned_at')
                ->lockForUpdate();

            if ($mode === 'asset_ids') {
                $query->whereIn('asset_id', $ids);
            } else {
                $query->whereIn('id', $ids);
            }

            $pivots = $query->get();

            if ($pivots->isEmpty()) {
                return ['pivots' => collect(), 'asset_ids' => []];
            }

            $pivotIds = $pivots->pluck('id')->all();
            $assetIds = $pivots->pluck('asset_id')->filter()->all();

            AssignmentAsset::whereIn('id', $pivotIds)->update([
                'returned_at'  => now(),
                'return_notes' => $notes,
                'returned_by'  => $returnedByUserId,
            ]);

            $availableStatus = Status::resolve('Disponible');
            if ($availableStatus && !empty($assetIds)) {
                Asset::whereIn('id', $assetIds)->update(['status_id' => $availableStatus->id]);
            }

            foreach ($pivots as $pivot) {
                if ($pivot->asset) {
                    AssetEvent::log($pivot->asset, 'devolucion', $availableStatus?->name ?? 'Disponible', [
                        'assignment_id'   => $assignment->id,
                        'collaborator_id' => $assignment->collaborator_id,
                        'notes'           => $notes,
                    ]);
                }
            }

            return ['pivots' => $pivots, 'asset_ids' => $assetIds];
        });
    }
}
