<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 2 — anade updated_by + soft deletes a tablas core.
 *
 * - assets: ya tienen updated_by + soft deletes (skip).
 * - actas: agregar updated_by y deleted_at si faltan.
 * - users: agregar updated_by y deleted_at si faltan.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('actas')) {
            Schema::table('actas', function (Blueprint $table) {
                if (!Schema::hasColumn('actas', 'updated_by')) {
                    $table->foreignId('updated_by')->nullable()->after('created_by')
                          ->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('actas', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'updated_by')) {
                    $table->unsignedBigInteger('updated_by')->nullable()->after('password');
                }
                if (!Schema::hasColumn('users', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('actas')) {
            Schema::table('actas', function (Blueprint $table) {
                if (Schema::hasColumn('actas', 'updated_by')) {
                    try { $table->dropConstrainedForeignId('updated_by'); }
                    catch (\Throwable $e) { $table->dropColumn('updated_by'); }
                }
                if (Schema::hasColumn('actas', 'deleted_at')) {
                    $table->dropSoftDeletes();
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'updated_by')) {
                    $table->dropColumn('updated_by');
                }
                if (Schema::hasColumn('users', 'deleted_at')) {
                    $table->dropSoftDeletes();
                }
            });
        }
    }
};
