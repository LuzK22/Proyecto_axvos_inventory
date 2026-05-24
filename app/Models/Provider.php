<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;

class Provider extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'name',
        'nit',
        'contact_name',
        'email',
        'phone',
        'address',
        'type',
        'is_active',
    ];

    public function getActivitylogOptions(): \Spatie\Activitylog\LogOptions
    {
        return \Spatie\Activitylog\LogOptions::defaults()
            -\u003elogOnly(['name', 'nit', 'contact_name', 'email', 'phone', 'address', 'type', 'is_active'])
            -\u003elogOnlyDirty()
            -\u003edontSubmitEmptyLogs()
            -\u003esetDescriptionForEvent(fn(string $eventName) => "Proveedor {$eventName}");
    }


    public function assets()
    {
        return $this->hasMany(Asset::class);
    }
}