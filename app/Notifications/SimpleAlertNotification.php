<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SimpleAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $title,
        private readonly string $message,
        private readonly string $link,
        private readonly string $icon      = 'fas fa-bell',
        private readonly string $iconColor = 'text-primary',
        private readonly string $dedupeKey = '',
    ) {}

    public function via(object $notifiable): array
    {
        return array_filter(['database', $notifiable->email ? 'mail' : null]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('[AXVOS] ' . $this->title)
            ->greeting($this->title)
            ->line($this->message)
            ->action('Ver detalle', $this->link)
            ->line('Sistema AXVOS Inventory.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title'      => $this->title,
            'message'    => $this->message,
            'link'       => $this->link,
            'icon'       => $this->icon,
            'icon_color' => $this->iconColor,
            'dedupe_key' => $this->dedupeKey,
        ];
    }
}
