<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckWarranties extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory:check-warranties';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verifica activos cuyas garantías o mantenimientos están próximos a vencer y envía alertas';

    public function handle()
    {
        $targetDate = now()->addDays(30)->toDateString();
        
        $expiringWarranties = \App\Models\Asset::whereDate('warranty_expires_at', $targetDate)->get();
        $upcomingMaintenance = \App\Models\Asset::whereDate('next_maintenance_at', $targetDate)->get();

        if ($expiringWarranties->isEmpty() && $upcomingMaintenance->isEmpty()) {
            $this->info('No hay garantías ni mantenimientos próximos a vencer en 30 días.');
            return;
        }

        $admins = \App\Models\User::role(['Admin', 'Gestor_General'])->get();

        if ($expiringWarranties->isNotEmpty()) {
            \Illuminate\Support\Facades\Notification::send($admins, new \App\Notifications\WarrantyExpiringNotification($expiringWarranties, 'garantía'));
            $this->info("Notificación enviada por {$expiringWarranties->count()} garantías a punto de vencer.");
        }

        if ($upcomingMaintenance->isNotEmpty()) {
            \Illuminate\Support\Facades\Notification::send($admins, new \App\Notifications\WarrantyExpiringNotification($upcomingMaintenance, 'mantenimiento'));
            $this->info("Notificación enviada por {$upcomingMaintenance->count()} mantenimientos próximos.");
        }
    }
}
