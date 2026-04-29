<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportRow extends Model
{
    protected $fillable = [
        'import_job_id',
        'row_number',
        'status',
        'payload',
        'errors',
        'error_message',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'errors' => 'array',
        'processed_at' => 'datetime',
    ];

    public function job()
    {
        return $this->belongsTo(ImportJob::class, 'import_job_id');
    }
}
