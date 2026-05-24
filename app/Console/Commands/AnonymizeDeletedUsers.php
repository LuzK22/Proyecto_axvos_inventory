<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class AnonymizeDeletedUsers extends Command
{
    protected $signature = 'privacy:anonymize-deleted-users {--days=1095 : Días de retención antes de anonimizar}';
    protected $description = 'Anonimiza la información personal de los usuarios que han sido eliminados por más de X días';

    public function handle()
    {
        $days = (int) $this->option('days');
        $this->info("Buscando usuarios eliminados hace más de {$days} días...");

        $thresholdDate = now()->subDays($days);

        $users = User::onlyTrashed()
            ->where('deleted_at', '<', $thresholdDate)
            ->where('email', 'not like', '%@anonymized.local')
            ->get();

        if ($users->isEmpty()) {
            $this->info('No se encontraron usuarios para anonimizar.');
            return;
        }

        foreach ($users as $user) {
            $hash = Str::random(10);
            $user->updateQuietly([
                'name' => "Usuario Anonimizado {$hash}",
                'email' => "{$hash}@anonymized.local",
                'username' => "anon_{$hash}",
            ]);
            $this->line("Usuario ID {$user->id} anonimizado.");
        }

        $this->info("Se han anonimizado {$users->count()} usuarios.");
    }
}
