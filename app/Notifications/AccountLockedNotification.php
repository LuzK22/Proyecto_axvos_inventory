<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountLockedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly User $lockedUser,
        private readonly string $ipAddress = ''
    ) {}

    public function via(object $notifiable): array
    {
        // Alerta crítica de seguridad: siempre base de datos + email si el notifiable tiene email
        return array_filter(['database', $notifiable->email ? 'mail' : null]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);
        return (new MailMessage())
            ->error()
            ->subject('[AXVOS] ⚠️ Cuenta bloqueada: ' . $this->lockedUser->name)
            ->greeting('Alerta de seguridad')
            ->line($data['message'])
            ->line('Por favor, verifica si se trata de un intento no autorizado.')
            ->action('Gestionar usuarios', route('admin.users.index'))
            ->line('Puedes desbloquear la cuenta manualmente desde el panel de usuarios.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title'       => 'Cuenta bloqueada',
            'message'     => "La cuenta de {$this->lockedUser->name} fue bloqueada por " .
                             User::MAX_LOGIN_ATTEMPTS . ' intentos fallidos de acceso.' .
                             ($this->ipAddress ? " IP: {$this->ipAddress}" : ''),
            'link'        => route('admin.users.index'),
            'icon'        => 'fas fa-lock',
            'icon_color'  => 'text-danger',
            'user_id'     => $this->lockedUser->id,
            'ip_address'  => $this->ipAddress,
            'dedupe_key'  => "account_locked:{$this->lockedUser->id}:" . now()->toDateString(),
        ];
    }
}
