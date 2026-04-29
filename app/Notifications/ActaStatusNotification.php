<?php

namespace App\Notifications;

use App\Models\Acta;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ActaStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    // Status → legible
    private const STATUS_LABELS = [
        Acta::STATUS_ENVIADA               => 'enviada para firma',
        Acta::STATUS_FIRMADA_COLABORADOR   => 'firmada por el colaborador',
        Acta::STATUS_FIRMADA_RESPONSABLE   => 'firmada por el responsable',
        Acta::STATUS_COMPLETADA            => 'completada y archivada',
        Acta::STATUS_RECHAZADA             => 'rechazada',
    ];

    private const STATUS_ICONS = [
        Acta::STATUS_ENVIADA               => ['fas fa-paper-plane', 'text-info'],
        Acta::STATUS_FIRMADA_COLABORADOR   => ['fas fa-signature',   'text-primary'],
        Acta::STATUS_FIRMADA_RESPONSABLE   => ['fas fa-check-double','text-primary'],
        Acta::STATUS_COMPLETADA            => ['fas fa-check-circle','text-success'],
        Acta::STATUS_RECHAZADA             => ['fas fa-times-circle','text-danger'],
    ];

    public function __construct(
        private readonly Acta   $acta,
        private readonly string $newStatus
    ) {}

    public function via(object $notifiable): array
    {
        return array_filter(['database', $notifiable->email ? 'mail' : null]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);
        return (new MailMessage())
            ->subject('[AXVOS] Acta #' . $this->acta->id . ' — ' . ucfirst($data['message']))
            ->greeting('Actualización de acta')
            ->line($data['message'])
            ->action('Ver acta', $data['link'])
            ->line('Sistema AXVOS Inventory.');
    }

    public function toArray(object $notifiable): array
    {
        $label     = self::STATUS_LABELS[$this->newStatus] ?? $this->newStatus;
        [$icon, $color] = self::STATUS_ICONS[$this->newStatus] ?? ['fas fa-file-alt', 'text-muted'];

        $collaboratorName = $this->acta->assignment?->collaborator?->full_name
            ?? $this->acta->loan?->collaborator?->full_name
            ?? 'Sin destinatario';

        return [
            'title'      => 'Acta actualizada',
            'message'    => "El acta #{$this->acta->id} de {$collaboratorName} fue {$label}.",
            'link'       => route('actas.show', $this->acta),
            'icon'       => $icon,
            'icon_color' => $color,
            'acta_id'    => $this->acta->id,
            'status'     => $this->newStatus,
            'dedupe_key' => "acta_status:{$this->acta->id}:{$this->newStatus}",
        ];
    }
}
