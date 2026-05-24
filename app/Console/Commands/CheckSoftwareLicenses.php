<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SoftwareLicense;
use App\Models\User;
use App\Notifications\SoftwareLicenseExpiringNotification;
use Illuminate\Support\Facades\Notification;

class CheckSoftwareLicenses extends Command
{
    protected $signature = 'inventory:check-licenses';
    protected $description = 'Verifica licencias de software próximas a vencer (30 días) y envía alertas a los administradores';

    public function handle()
    {
        $targetDate = now()->addDays(30)->toDateString();
        
        $expiringLicenses = SoftwareLicense::whereDate('expiration_date', $targetDate)->get();

        if ($expiringLicenses->isEmpty()) {
            $this->info('No hay licencias de software próximas a vencer en 30 días.');
            return;
        }

        $admins = User::role(['Admin', 'Gestor_General'])->get();

        Notification::send($admins, new SoftwareLicenseExpiringNotification($expiringLicenses));
        $this->info("Notificación enviada por {$expiringLicenses->count()} licencias de software próximas a vencer.");
    }
}
