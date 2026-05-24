<?php

namespace App\Notifications;

use App\Models\Loan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoanRegisteredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Loan   $loan,
        private readonly string $loanUrl
    ) {}

    public function via(object $notifiable): array
    {
        return array_filter(['database', $notifiable->email ? 'mail' : null]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);
        return (new MailMessage())
            ->subject('[AXVOS] Nuevo préstamo registrado: ' . $data['asset_code'])
            ->greeting('Nuevo préstamo registrado')
            ->line($data['message'])
            ->action('Ver préstamo', $this->loanUrl)
            ->line('Sistema AXVOS Inventory.');
    }

    public function toArray(object $notifiable): array
    {
        $loan      = $this->loan->loadMissing(['asset.type', 'collaborator']);
        $code      = $loan->asset?->internal_code ?? '—';
        $recipient = $loan->collaborator?->full_name ?? 'Sin colaborador';
        $vence     = $loan->end_date?->format('d/m/Y') ?? '—';

        return [
            'title'      => 'Nuevo préstamo registrado',
            'message'    => "Activo {$code} prestado a {$recipient}. Vence: {$vence}.",
            'link'       => $this->loanUrl,
            'icon'       => 'fas fa-hand-holding',
            'icon_color' => 'text-info',
            'loan_id'    => $loan->id,
            'dedupe_key' => "loan_created:{$loan->id}",
        ];
    }
}
