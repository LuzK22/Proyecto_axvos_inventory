<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\AccountLocked;
use App\Models\User;
use App\Notifications\AccountLockedNotification;
use Illuminate\Support\Facades\Notification;

class SendAccountLockedNotification
{
    /**
     * Notifica a todos los Admins cuando una cuenta es bloqueada por
     * intentos fallidos.  Se ejecuta de forma síncrona porque es
     * una alerta de seguridad crítica — no debe quedar en cola.
     */
    public function handle(AccountLocked $event): void
    {
        $admins = User::role(UserRole::securityRecipients())->get();

        if ($admins->isNotEmpty()) {
            Notification::send(
                $admins,
                new AccountLockedNotification($event->user, $event->ipAddress)
            );
        }
    }
}
