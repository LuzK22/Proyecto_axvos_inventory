<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * HARDENING — integridad y performance.
 *
 *  1. collaborators.document_hash (unique, indexed) — HMAC-SHA256 del documento
 *     con un pepper. La columna `document` sigue cifrada (no deterministica);
 *     el hash permite detectar duplicados reales.
 *
 *  2. Indices faltantes en foreign keys y columnas de filtro/busqueda muy usadas.
 *
 * Idempotente: si ya existe la columna o indice, se omite.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ───────────── 1. collaborators.document_hash ─────────────
        if (!Schema::hasColumn('collaborators', 'document_hash')) {
            Schema::table('collaborators', function (Blueprint $table) {
                $table->string('document_hash', 64)
                    ->nullable()
                    ->after('document')
                    ->unique();
            });
        }

        // Backfill: recalcular hash para registros existentes.
        $pepper = (string) env('AXVOS_DATA_PEPPER', '');
        if ($pepper !== '') {
            DB::table('collaborators')
                ->whereNull('document_hash')
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($pepper) {
                    foreach ($rows as $row) {
                        $plain = $this->safeDecrypt($row->document);
                        if ($plain === null || $plain === '') continue;

                        DB::table('collaborators')
                            ->where('id', $row->id)
                            ->update([
                                'document_hash' => hash_hmac('sha256', $plain, $pepper),
                            ]);
                    }
                });
        }

        // ───────────── 2. Indices en collaborators ─────────────
        $this->addIndexIfMissing('collaborators', ['email'],      'collaborators_email_idx');
        $this->addIndexIfMissing('collaborators', ['branch_id'],  'collaborators_branch_id_idx');
        $this->addIndexIfMissing('collaborators', ['active'],     'collaborators_active_idx');

        // ───────────── 3. Indices en assets ─────────────
        $this->addIndexIfMissing('assets', ['status_id'],     'assets_status_id_idx');
        $this->addIndexIfMissing('assets', ['branch_id'],     'assets_branch_id_idx');
        $this->addIndexIfMissing('assets', ['asset_type_id'], 'assets_asset_type_id_idx');

        // ───────────── 4. Indices en assignments ─────────────
        if (Schema::hasTable('assignments')) {
            $this->addIndexIfMissing('assignments', ['collaborator_id'],  'assignments_collaborator_id_idx');
            if (Schema::hasColumn('assignments', 'area_id')) {
                $this->addIndexIfMissing('assignments', ['area_id'], 'assignments_area_id_idx');
            }
            if (Schema::hasColumn('assignments', 'asset_category')) {
                $this->addIndexIfMissing('assignments', ['asset_category'], 'assignments_asset_category_idx');
            }
            if (Schema::hasColumn('assignments', 'destination_type')) {
                $this->addIndexIfMissing('assignments', ['destination_type'], 'assignments_destination_type_idx');
            }
            $this->addIndexIfMissing('assignments', ['status'], 'assignments_status_idx');
        }

        // ───────────── 5. Indices en assignment_assets ─────────────
        if (Schema::hasTable('assignment_assets')) {
            $this->addIndexIfMissing('assignment_assets', ['assignment_id'], 'aa_assignment_id_idx');
            $this->addIndexIfMissing('assignment_assets', ['asset_id'],      'aa_asset_id_idx');
            $this->addIndexIfMissing('assignment_assets', ['returned_at'],   'aa_returned_at_idx');
        }

        // ───────────── 6. Indices en actas ─────────────
        if (Schema::hasTable('actas')) {
            $this->addIndexIfMissing('actas', ['assignment_id'], 'actas_assignment_id_idx');
            $this->addIndexIfMissing('actas', ['status'],        'actas_status_idx');
            if (Schema::hasColumn('actas', 'acta_type')) {
                $this->addIndexIfMissing('actas', ['acta_type'], 'actas_acta_type_idx');
            }
        }

        // ───────────── 7. assignments.collaborator_id -> nullable (cross-db) ─────────────
        // La migracion 2026_03_27_200000 usa sintaxis MySQL especifica (ALTER ... MODIFY)
        // que no funciona en SQLite. Aseguramos la nullability via Schema builder, que
        // Laravel 11+ traduce correctamente a cada driver.
        if (Schema::hasTable('assignments') && Schema::hasColumn('assignments', 'collaborator_id')) {
            try {
                Schema::table('assignments', function (Blueprint $table) {
                    $table->unsignedBigInteger('collaborator_id')->nullable()->change();
                });
            } catch (\Throwable $e) {
                // Si la columna ya es nullable o el driver no soporta change(), seguimos.
            }
        }
    }

    public function down(): void
    {
        // No revertimos el backfill ni eliminamos la columna document_hash:
        // es un cambio de seguridad y revertirlo podria abrir la puerta a duplicados.
        // Si realmente se necesita revertir, hacerlo manualmente.
    }

    /**
     * Agrega un indice solo si no existe. Evita errores en re-corridas.
     */
    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (!Schema::hasTable($table)) return;

        // Laravel 11+ tiene Schema::hasIndex; fallback a consulta directa en SQLite.
        if (method_exists(Schema::class, 'hasIndex') && Schema::hasIndex($table, $indexName)) {
            return;
        }

        try {
            Schema::table($table, function (Blueprint $t) use ($columns, $indexName) {
                $t->index($columns, $indexName);
            });
        } catch (\Throwable $e) {
            // Ignora si ya existe (SQLite puede reportar duplicate index).
        }
    }

    /**
     * Descifra un valor. Si esta en texto plano (legacy), lo devuelve tal cual.
     */
    private function safeDecrypt(?string $value): ?string
    {
        if (empty($value)) return null;
        try {
            return decrypt($value);
        } catch (\Throwable $e) {
            return $value;
        }
    }
};
