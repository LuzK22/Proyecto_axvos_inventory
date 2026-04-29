<?php

namespace App\Events;

use App\Models\Acta;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ActaStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Acta   $acta,
        public readonly string $newStatus,
        public readonly int    $triggeredByUserId
    ) {}
}
