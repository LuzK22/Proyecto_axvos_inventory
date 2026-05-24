<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\AssetDisposed;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class SendAssetDisposedNotification implements ShouldQueue
{
    /**
     * Notifica a Admins y Aprobadores cuando una baja es aprobada.
     * Excluye al aprobador que realizó la acción.
     */
    public function handle(AssetDisposed $event): void
    {
        $dr   = $event->deletionRequest->loadMissing(['asset.type', 'requestedBy']);
        $code = $dr->asset?->internal_code ?? '—';

        $recipients = User::role([UserRole::Admin->value, UserRole::Aprobador->value])
            ->where('id', '!=', $event->approvedByUserId)
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $message = "Activo {$code} dado de baja. Motivo: {$dr->reason_label}.";
        $link    = route('admin.deletion-requests.index');

        foreach ($recipients as $user) {
            $user->notify(new \App\Notifications\SimpleAlertNotification(
                title:    'Baja de activo aprobada',
                message:  $message,
                link:     $link,
                icon:     'fas fa-trash-alt',
                iconColor: 'text-danger',
                dedupeKey: "asset_disposed:{$dr->id}",
            ));
        }
    }
}
