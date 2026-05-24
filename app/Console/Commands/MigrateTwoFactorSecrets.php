<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;

class MigrateTwoFactorSecrets extends Command
{
    protected $signature = 'security:migrate-2fa-secrets';
    protected $description = 'Migra los secretos 2FA en texto plano a formato cifrado';

    public function handle()
    {
        $this->info('Iniciando migración de secretos 2FA...');
        
        $users = User::whereNotNull('two_factor_secret')->get();
        $migrated = 0;
        $alreadyEncrypted = 0;

        foreach ($users as $user) {
            $raw = $user->getRawOriginal('two_factor_secret');
            
            try {
                // Intentar descifrar (para ver si ya está cifrado)
                decrypt($raw);
                $alreadyEncrypted++;
            } catch (DecryptException $e) {
                // Si falla, significa que está en texto plano y necesita migración
                // Como el modelo tiene el cast 'encrypted', al asignarlo y guardar,
                // Laravel lo cifrará automáticamente.
                $user->two_factor_secret = $raw;
                // Guardar silenciosamente para no disparar eventos innecesarios
                $user->saveQuietly();
                $migrated++;
            }
        }

        $this->info("Migración completada.");
        $this->line("- Migrados: {$migrated}");
        $this->line("- Ya estaban cifrados: {$alreadyEncrypted}");
    }
}
