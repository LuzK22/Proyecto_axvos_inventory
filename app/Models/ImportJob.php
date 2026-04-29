<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportJob extends Model
{
    protected $fillable = [
        'user_id',
        'entity_type',
        'original_filename',
        'file_path',
        'status',
        'total_rows',
        'valid_rows',
        'invalid_rows',
        'processed_rows',
        'metadata',
        'error_message',
        'previewed_at',
        'queued_at',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'previewed_at' => 'datetime',
        'queued_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rows()
    {
        return $this->hasMany(ImportRow::class);
    }
}
