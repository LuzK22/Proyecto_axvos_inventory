<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\AssignmentCreated;
use App\Models\User;
use App\Notifications\AssetAssignedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class SendAssignmentNotification implements ShouldQueue
{
    /**
     * Notifica a Admins y Auxiliares TI cuando se registra una nueva asignación.
     * Excluye al usuario que realizó la asignación (ya la conoce).
     */
    public function handle(AssignmentCreated $event): void
    {
        $recipients = User::role(UserRole::operationalRecipients())
            ->where('id', '!=', $event->createdByUserId)
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send(
                $recipients,
                new AssetAssignedNotification($event->assignment)
            );
        }
    }
}
