<?php

namespace App\Events;

use App\Models\Assignment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AssignmentCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Assignment $assignment,
        public readonly int        $createdByUserId
    ) {}
}
