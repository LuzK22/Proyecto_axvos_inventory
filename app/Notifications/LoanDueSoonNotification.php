<?php

namespace App\Notifications;

use App\Models\Loan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoanDueSoonNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Loan $loan,
        private readonly string $statusType
    ) {
    }

    public function via(object $notifiable): array
    {
        return array_filter(['database', $notifiable->email ? 'mail' : null]);
    }

    public function toArray(object $notifiable): array
    {
        $loan = $this->loan->loadMissing(['asset.type', 'collaborator', 'destinationBranch']);
        $isOverdue = $this->statusType === 'overdue';
        $borrowerName = $loan->collaborator?->full_name
            ?? $loan->destinationBranch?->name
            ?? 'Sin destinatario';
        $assetName = trim(implode(' ', array_filter([
            $loan->asset?->internal_code,
            $loan->asset?->brand,
            $loan->asset?->model,
        ])));
        $link = $loan->category === 'OTRO'
            ? route('assets.loans.show', $loan)
            : route('tech.loans.show', $loan);
        $daysRemaining = $loan->daysRemaining();

        return [
            'loan_id' => $loan->id,
            'asset_name' => $assetName !== '' ? $assetName : 'Activo sin nombre',
            'borrower_name' => $borrowerName,
            'due_date' => optional($loan->end_date)?->toDateString(),
            'days_remaining' => $daysRemaining,
            'status_type' => $this->statusType,
            'title' => $isOverdue ? 'Préstamo vencido' : 'Préstamo próximo a vencer',
            'message' => $isOverdue
                ? "El préstamo #{$loan->id} de {$borrowerName} venció el {$loan->end_date?->format('d/m/Y')}."
                : "El préstamo #{$loan->id} de {$borrowerName} vence en {$daysRemaining} día(s).",
            'link' => $link,
            'icon' => $isOverdue ? 'fas fa-exclamation-circle' : 'fas fa-clock',
            'icon_color' => $isOverdue ? 'text-danger' : 'text-warning',
            'dedupe_key' => "loan:{$loan->id}:{$this->statusType}:" . now()->toDateString(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Notificación de préstamo')
            ->line($this->toArray($notifiable)['message']);
    }
}