<?php

namespace App\Models\Concerns;

/**
 * Auto-populate created_by / updated_by con auth()->id() en cada save.
 *
 * Uso: simplemente `use TracksUserChanges;` en el modelo.
 * Requisito: la tabla debe tener columnas `created_by` y/o `updated_by` (nullable).
 *
 * Sprint 2 — auditoria mejorada en tablas core (Asset, Acta, User).
 */
trait TracksUserChanges
{
    public static function bootTracksUserChanges(): void
    {
        static::creating(function ($model) {
            $userId = auth()->id();
            if (!$userId) {
                return;
            }

            if (in_array('created_by', $model->getFillable(), true) && empty($model->created_by)) {
                $model->created_by = $userId;
            }
            if (in_array('updated_by', $model->getFillable(), true) && empty($model->updated_by)) {
                $model->updated_by = $userId;
            }
        });

        static::updating(function ($model) {
            $userId = auth()->id();
            if (!$userId) {
                return;
            }

            if (in_array('updated_by', $model->getFillable(), true)) {
                $model->updated_by = $userId;
            }
        });
    }
}
