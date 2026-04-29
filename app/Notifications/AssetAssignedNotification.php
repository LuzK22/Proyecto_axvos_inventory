<?php

namespace App\Notifications;

use App\Models\Assignment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssetAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Assignment $assignment) {}

    public function via(object $notifiable): array
    {
        return array_filter(['database', $notifiable->email ? 'mail' : null]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);
        return (new MailMessage())
            ->subject('[AXVOS] Nueva asignación: ' . $data['recipient'])
            ->greeting('Nueva asignación registrada')
            ->line($data['message'])
            ->action('Ver asignación', $data['link'])
            ->line('Sistema AXVOS Inventory.');
    }

    public function toArray(object $notifiable): array
    {
        $assignment = $this->assignment->loadMissing(['collaborator', 'assets.type', 'area']);

        $recipient = $assignment->collaborator?->full_name
            ?? $assignment->area?->name
            ?? 'Sin destinatario';

        $assetCount = $assignment->assets->count();
        $category   = $assignment->assets->first()?->type?->category ?? 'TI';
        $route      = $category === 'OTRO'
            ? route('assets.assignments.show', $assignment)
            : route('tech.assignments.show', $assignment);

        return [
            'title'         => 'Nueva asignación registrada',
            'message'       => "Se asignaron {$assetCount} activo(s) a {$recipient}.",
            'link'          => $route,
            'icon'          => 'fas fa-user-check',
            'icon_color'    => 'text-success',
            'assignment_id' => $assignment->id,
            'recipient'     => $recipient,
            'asset_count'   => $assetCount,
            'dedupe_key'    => "assignment_created:{$assignment->id}",
        ];
    }
}
