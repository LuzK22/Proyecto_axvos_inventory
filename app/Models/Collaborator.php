<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Collaborator extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'full_name',
        'document',
        'document_hash',
        'email',
        'phone',
        'position',
        'area',
        'modalidad_trabajo',
        'branch_id',
        'active',
    ];

    protected $casts = [];

    /**
     * Scope de filtro por sucursal para listados (Sprint 2 - segregacion por branch).
     *
     * Regla:
     *   - Admin / Gestor_General / Auditor ven TODOS los colaboradores.
     *   - Otros roles con branch_id: solo colaboradores de su sucursal.
     *   - Usuarios sin branch_id: sin filtro (edge).
     */
    public function scopeForUser($query, $user)
    {
        if (!$user) {
            return $query;
        }

        if ($user->hasAnyRole(['Admin', 'Gestor_General', 'Auditor'])) {
            return $query;
        }

        if (!$user->branch_id) {
            return $query;
        }

        return $query->where($this->getTable() . '.branch_id', $user->branch_id);
    }

    /**
     * Hook: antes de cada save, recalcular document_hash desde el documento en claro.
     *
     * document_hash es HMAC-SHA256(documento, AXVOS_DATA_PEPPER). Es deterministico
     * y permite detectar duplicados aunque la columna `document` este cifrada con
     * una funcion no-deterministica.
     */
    protected static function booted(): void
    {
        static::saving(function (self $model) {
            if (!$model->isDirty('document')) return;

            $plain = $model->attributes['document'] ?? null;
            // En $model->attributes el valor esta cifrado (ya paso por el setter).
            // Para el hash necesitamos el plaintext: lo pasamos via atributo temporal.
            $plainText = $model->getPendingDocumentPlain();
            if ($plainText === null || $plainText === '') {
                $model->document_hash = null;
                return;
            }

            $model->document_hash = self::computeDocumentHash($plainText);
        });
    }

    /**
     * Buffer del plaintext del documento en la request actual.
     * Se setea desde el Attribute accessor y se consume en el booted hook.
     */
    protected ?string $pendingDocumentPlain = null;

    protected function getPendingDocumentPlain(): ?string
    {
        return $this->pendingDocumentPlain;
    }

    /**
     * Calcula el hash deterministico de un documento.
     * Uso: Collaborator::computeDocumentHash('12345678') para busquedas o validaciones.
     */
    public static function computeDocumentHash(string $plaintext): string
    {
        $pepper = (string) env('AXVOS_DATA_PEPPER', '');
        if ($pepper === '') {
            throw new \RuntimeException(
                'AXVOS_DATA_PEPPER no esta definido en .env. Requerido para unicidad de documentos.'
            );
        }
        return hash_hmac('sha256', trim($plaintext), $pepper);
    }

    /**
     * Scope para buscar colaborador por documento en claro (usa el hash).
     */
    public function scopeByDocument($query, string $plaintext)
    {
        return $query->where('document_hash', self::computeDocumentHash($plaintext));
    }

    /**
     * Cedula: intenta descifrar, devuelve valor plano si falla.
     * Permite migracion gradual de valores sin cifrar.
     *
     * set: ademas de cifrar, guarda el plaintext en buffer para que el hook
     * de saving() pueda calcular document_hash deterministico.
     */
    protected function document(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (empty($value)) return $value;
                try {
                    return decrypt($value);
                } catch (\Exception $e) {
                    return $value; // valor plano (registros antiguos)
                }
            },
            set: function ($value) {
                if (empty($value)) {
                    $this->pendingDocumentPlain = null;
                    return $value;
                }
                $this->pendingDocumentPlain = trim((string) $value);
                return encrypt($this->pendingDocumentPlain);
            },
        );
    }

    /**
     * Teléfono: misma lógica tolerante al cifrado.
     */
    protected function phone(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (empty($value)) return $value;
                try {
                    return decrypt($value);
                } catch (\Exception $e) {
                    return $value;
                }
            },
            set: fn ($value) => !empty($value) ? encrypt($value) : $value,
        );
    }

    public function getActivitylogOptions(): LogOptions
    {
        // IMPORTANTE: no loguear 'document' ni 'phone' (datos sensibles).
        // El activity log queda en texto plano en DB; cifrar o hashearlos derrota el proposito.
        return LogOptions::defaults()
            ->logOnly(['full_name', 'email', 'position', 'area', 'branch_id', 'active', 'modalidad_trabajo'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $eventName) => "Colaborador {$eventName}");
    }

    // ─── Relaciones ────────────────────────────────────────

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Historial completo de asignaciones
     */
    public function assignments()
    {
        return $this->hasMany(Assignment::class);
    }

    /**
     * Asignaciones activas (con al menos un activo pendiente)
     */
    public function activeAssignments()
    {
        return $this->hasMany(Assignment::class)->where('status', 'activa');
    }

    /**
     * Activos actualmente asignados (a través de assignment_assets)
     */
    public function assignedAssets()
    {
        return Asset::whereHas('assignmentAssets', function ($q) {
            $q->whereNull('returned_at')
              ->whereHas('assignment', fn($a) => $a->where('collaborator_id', $this->id));
        });
    }

    public function workstationsInCharge()
    {
        return $this->hasMany(Workstation::class, 'responsible_id');
    }

    // ─── Helpers ───────────────────────────────────────────

    public function getModalidadLabelAttribute(): string
    {
        return match($this->modalidad_trabajo) {
            'remoto'     => 'Remoto',
            'hibrido'    => 'Híbrido',
            'presencial' => 'Presencial',
            default      => 'Presencial',
        };
    }

    public function getModalidadBadgeAttribute(): string
    {
        return match($this->modalidad_trabajo) {
            'remoto'     => 'badge bg-info',
            'hibrido'    => 'badge bg-warning text-dark',
            'presencial' => 'badge bg-success',
            default      => 'badge bg-success',
        };
    }
}
