<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Status extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = ['name', 'color', 'active'];

    /**
     * Resuelve un estado por nombre con tolerancia a alias y lo crea si no existe.
     */
    public static function resolve(string $name, ?string $color = null): self
    {
        $canonical = self::canonicalName($name);
        $variants = collect([$canonical])
            ->merge(self::aliasesFor($canonical))
            ->unique()
            ->values()
            ->all();

        $status = self::query()->whereIn('name', $variants)->first();
        if ($status) {
            return $status;
        }

        return self::create([
            'name' => $canonical,
            'color' => $color ?? self::defaultColorFor($canonical),
            'active' => true,
        ]);
    }

    private static function aliasesFor(string $canonical): array
    {
        return match ($canonical) {
            'Mantenimiento' => ['En Mantenimiento'],
            'En Garantía' => ['En Garantia', 'Garantía', 'Garantia'],
            default => [],
        };
    }

    private static function canonicalName(string $name): string
    {
        $normalized = mb_strtolower(trim($name), 'UTF-8');

        return match ($normalized) {
            'en mantenimiento' => 'Mantenimiento',
            'mantenimiento' => 'Mantenimiento',
            'en garantia', 'en garantía' => 'En Garantía',
            'garantia', 'garantía' => 'En Garantía',
            default => trim($name),
        };
    }

    private static function defaultColorFor(string $name): string
    {
        return match ($name) {
            'Disponible' => 'success',
            'Asignado' => 'primary',
            'Mantenimiento', 'Préstamo' => 'warning',
            'En Garantía', 'En Traslado' => 'info',
            'Baja' => 'danger',
            'Donado', 'Vendido' => 'dark',
            default => 'secondary',
        };
    }

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'color', 'active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $eventName) => "Estado {$eventName}");
    }

    public function getBadgeClassAttribute(): string
    {
        return match($this->color) {
            'success'   => 'badge-success',
            'primary'   => 'badge-primary',
            'secondary' => 'badge-secondary',
            'warning'   => 'badge-warning text-dark',
            'info'      => 'badge-info',
            'danger'    => 'badge-danger',
            'light'     => 'badge-light text-dark',
            default     => 'badge-secondary',
        };
    }
}
