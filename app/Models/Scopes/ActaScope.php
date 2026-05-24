<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class ActaScope implements Scope
{
    /**
     * Roles que pueden ver las actas de TODAS las sucursales
     */
    const GLOBAL_ROLES = ['Admin', 'Gestor_General', 'Auditor'];

    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        if (!$user) {
            return;
        }

        // Roles globales no tienen filtro de sucursal
        if ($user->hasAnyRole(self::GLOBAL_ROLES)) {
            return;
        }

        // Si el usuario no tiene sucursal, no ve nada o ve cosas sin sucursal.
        if (!$user->branch_id) {
            $builder->whereRaw('1 = 0');
            return;
        }

        // Mostrar solo actas donde la entidad destino (colaborador, area, o sucursal destino)
        // pertenece a la sucursal del usuario activo.
        $branchId = $user->branch_id;
        
        $builder->where(function ($q) use ($branchId) {
            $q->whereHas('assignment.collaborator', function ($q2) use ($branchId) {
                $q2->where('branch_id', $branchId);
            })->orWhereHas('assignment.area', function ($q2) use ($branchId) {
                $q2->where('branch_id', $branchId);
            })->orWhereHas('loan.collaborator', function ($q2) use ($branchId) {
                $q2->where('branch_id', $branchId);
            })->orWhereHas('loan.destinationBranch', function ($q2) use ($branchId) {
                $q2->where('id', $branchId);
            });
        });
    }
}
