<?php

namespace App\Events;

use App\Models\DeletionRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AssetDisposed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly DeletionRequest $deletionRequest,
        public readonly int             $approvedByUserId
    ) {}
}
