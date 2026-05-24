<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminSeeder extends Seeder
{
    /**
     * Crea (o asegura) el usuario administrador inicial.
     *
     * Idempotente: si el admin ya existe, NO se pisan password, 2FA ni datos
     * existentes. Solo garantiza que el rol "Admin" este asignado.
     *
     * Credenciales via .env (ADMIN_*). Nunca hardcodear en produccion.
     */
    public function run(): void
    {
        // 1. El rol debe existir con el mismo guard que usa la autenticacion (web).
        $adminRole = Role::firstOrCreate(
            ['name' => 'Admin', 'guard_name' => 'web']
        );

        // 2. Leer credenciales de entorno. Fallback solo para entornos locales.
        $username = env('ADMIN_USERNAME', 'admin');
        $email    = env('ADMIN_EMAIL', 'admin@axvos.local');
        $name     = env('ADMIN_NAME', 'Administrador');
        $password = env('ADMIN_PASSWORD');

        if (empty($password)) {
            if (app()->isProduction()) {
                throw new \RuntimeException(
                    'ADMIN_PASSWORD no definido en .env. Definelo antes de seedear en produccion.'
                );
            }
            // IMPORTANTE: ADMIN_PASSWORD debe estar definido en .env antes de seedear
            // en cualquier entorno que no sea local. En local, si no esta definido,
            // se genera una contrasena aleatoria de 24 chars (se mostrara en consola).
            $password = env('ADMIN_PASSWORD', \Illuminate\Support\Str::random(24));
            $this->command->warn("ADMIN_PASSWORD no definido. Password generada: {$password}");
        }

        // 3. firstOrCreate evita pisar password/2FA de un admin ya configurado.
        $admin = User::firstOrCreate(
            ['username' => $username],
            [
                'name'                => $name,
                'email'               => $email,
                'password'            => Hash::make($password),
                'email_verified_at'   => now(),
                'password_changed_at' => now(),
            ]
        );

        // 4. Asignar rol Admin (idempotente: Spatie no duplica).
        $admin->assignRole($adminRole);

        // 5. Limpiar cache de Spatie (si existia un estado viejo en cache).
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 6. Verificar que el pivot se escribio realmente. Si algo fallo silenciosamente,
        //    este check lo detecta y detiene el seed con un error claro.
        $admin->refresh();
        $pivotExists = DB::table('model_has_roles')
            ->where('role_id', $adminRole->id)
            ->where('model_id', $admin->id)
            ->where('model_type', $admin->getMorphClass())
            ->exists();

        if (!$pivotExists || !$admin->hasRole('Admin')) {
            throw new \RuntimeException(
                "Fallo al asignar rol Admin al usuario '{$username}'. " .
                'Verifica guards (config/permission.php) y que PermissionsSeeder/RolesSeeder hayan corrido antes.'
            );
        }

        $this->command->info('Admin asegurado:');
        $this->command->info("   Usuario: {$username}");
        $this->command->info("   Email:   {$email}");
        if ($admin->wasRecentlyCreated) {
            $this->command->warn('   (Usuario CREADO con password desde ADMIN_PASSWORD. Cambiala tras el primer login.)');
        } else {
            $this->command->info('   (Usuario ya existia. Password NO fue modificada.)');
        }
    }
}
