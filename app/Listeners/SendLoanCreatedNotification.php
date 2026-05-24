<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\LoanCreated;
use App\Models\User;
use App\Notifications\LoanRegisteredNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class SendLoanCreatedNotification implements ShouldQueue
{
    /**
     * Notifica a Admins y Auxiliares TI cuando se registra un nuevo préstamo.
     * Excluye al usuario que creó el préstamo.
     */
    public function handle(LoanCreated $event): void
    {
        $loan = $event->loan->loadMissing(['asset.type', 'collaborator']);

        $recipients = User::role(UserRole::operationalRecipients())
            ->where('id', '!=', $event->createdByUserId)
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $category  = $loan->asset?->type?->category ?? 'TI';
        $routeName = $category === 'OTRO' ? 'assets.loans.show' : 'tech.loans.show';
        $loanUrl   = route($routeName, $loan);

        Notification::send($recipients, new LoanRegisteredNotification($loan, $loanUrl));
    }
}
