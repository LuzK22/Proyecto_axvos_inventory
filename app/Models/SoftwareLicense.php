<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use App\Models\Concerns\TracksUserChanges;
use App\Models\Scopes\BranchScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SoftwareLicense extends Model
{
    use SoftDeletes, LogsActivity, TracksUserChanges;

    protected $fillable = [
        'name',
        'manufacturer',
        'license_key',
        'seats',
        'purchase_date',
        'expiration_date',
        'purchase_value',
        'branch_id',
        'observations',
        'created_by',
        'updated_by',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new BranchScope());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name',
                'manufacturer',
                'license_key',
                'seats',
                'purchase_date',
                'expiration_date',
                'purchase_value',
                'branch_id',
                'observations',
                'created_by',
                'updated_by',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $eventName) => "Licencia {$eventName}");
    }

    protected function casts(): array
    {
        return [
            'purchase_date'   => 'date',
            'expiration_date' => 'date',
            'license_key'     => 'encrypted',
            'purchase_value'  => 'decimal:2',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function licenseSeats(): HasMany
    {
        return $this->hasMany(SoftwareLicenseSeat::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
