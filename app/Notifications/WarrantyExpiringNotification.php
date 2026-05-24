<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WarrantyExpiringNotification extends Notification
{
    use Queueable;

    public $assets;
    public $type;

    public function __construct($assets, string $type)
    {
        $this->assets = $assets;
        $this->type = $type; // 'garantía' o 'mantenimiento'
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Alerta de {$this->type} próxima a vencer")
            ->greeting("Hola {$notifiable->name},")
            ->line("El sistema AXVOS ha detectado {$this->assets->count()} activos cuya {$this->type} está próxima a vencer (en 30 días).")
            ->line("A continuación el detalle de los equipos afectados:");

        foreach ($this->assets as $asset) {
            $date = $this->type === 'garantía' ? $asset->warranty_expires_at->format('Y-m-d') : $asset->next_maintenance_at->format('Y-m-d');
            $mail->line("- **[{$asset->internal_code}]** {$asset->brand} {$asset->model} (Vence: {$date})");
        }

        return $mail
            ->action('Ver Inventario', route('dashboard'))
            ->line('Por favor, realiza las gestiones pertinentes con el proveedor o equipo de soporte.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type,
            'count' => $this->assets->count(),
        ];
    }
}
