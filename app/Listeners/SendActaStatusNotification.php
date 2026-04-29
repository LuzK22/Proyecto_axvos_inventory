<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\ActaStatusChanged;
use App\Models\User;
use App\Notifications\ActaStatusNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class SendActaStatusNotification implements ShouldQueue
{
    /**
     * Notifica a Admins y Auxiliares TI cuando el estado de un acta cambia.
     * Excluye al usuario que generó el cambio.
     */
    public function handle(ActaStatusChanged $event): void
    {
        $recipients = User::role(UserRole::operationalRecipients())
            ->where('id', '!=', $event->triggeredByUserId)
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send(
                $recipients,
                new ActaStatusNotification($event->acta, $event->newStatus)
            );
        }
    }
}
