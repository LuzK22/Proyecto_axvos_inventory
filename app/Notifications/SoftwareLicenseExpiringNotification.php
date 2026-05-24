<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SoftwareLicenseExpiringNotification extends Notification
{
    use Queueable;

    public $licenses;

    public function __construct($licenses)
    {
        $this->licenses = $licenses;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Alerta: Licencia de Software próxima a vencer")
            ->greeting("Hola {$notifiable->name},")
            ->line("El sistema AXVOS ha detectado {$this->licenses->count()} licencias de software que están próximas a vencer (en 30 días).")
            ->line("A continuación el detalle de las licencias afectadas:");

        foreach ($this->licenses as $license) {
            $date = $license->expiration_date->format('d/m/Y');
            $manufacturer = $license->manufacturer ?? 'N/A';
            $mail->line("- **{$license->name}** (Fabricante: {$manufacturer}, Vence: {$date})");
        }

        return $mail
            ->action('Ver Licencias', route('tech.software-licenses.index'))
            ->line('Por favor, realiza las gestiones pertinentes de renovación.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'count' => $this->licenses->count(),
        ];
    }
}
