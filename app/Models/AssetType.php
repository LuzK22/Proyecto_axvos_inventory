<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class AssetType extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'code', 'category', 'subcategory', 'active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $e) => "Tipo de activo {$e}");
    }
    
    protected $fillable = [
        'name',
        'code',         // Código corto de 3 letras — ej: "POR", "SIL"
        'category',     // "TI" | "OTRO"
        'subcategory',  // Solo OTRO — ej: "Mobiliario", "Enseres", "Redes" (nullable)
        'prefix',       // Prefijo completo — ej: "TI-POR", "OTRO-SIL" (generado automáticamente)
        'active',
        'created_by',
    ];



    /**
     * Boot - Generar automáticamente el prefix si no existe
     */
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($assetType) {
            if (empty($assetType->prefix)) {
                $assetType->prefix = $assetType->category . '-' . $assetType->code;
            }
        });
    }

    /**
     * Relacion: un tipo tiene muchos activos
     */
    public function assets()
    {
        return $this->hasMany(Asset::class, 'asset_type_id');
    }

     // Usuario que creo el tipo
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Solo tipos activos (para selects en forms)
     */
    public function scopeActive($query)
    {
        return $query->where('active', true);
    }


    /**
     * Generar código de activo automático
     * Ejemplo: TI-POR-00001, OTRO-SIL-00001
     */
    public function generateAssetCode($sequence)
    {
        // Usar generatePrefix() si no hay prefix
        if (empty($this->prefix)) {
            $this->prefix = $this->category . '-' . $this->code;
            $this->save();
        }
        
        return sprintf(
            "%s-%05d", 
            $this->prefix,  // Ej: "TI-POR"
            $sequence       // Ej: 1 → "00001"
        );
    }
}
