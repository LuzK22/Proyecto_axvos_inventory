<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crea usuarios demo, uno por rol. Solo para entornos local / staging.
 *
 * BUG ANTERIOR corregido aqui:
 *   - assignRole($roleName) sin verificar guard lanzaba RoleDoesNotExist si
 *     los guards no coincidian, dejando al User creado SIN rol (pivot vacio).
 *
 * Patron robusto ahora:
 *   - Role::firstOrCreate con guard_name explicito (web)
 *   - User::firstOrCreate dentro de transaccion con assignRole
 *   - Verificacion del pivot via hasRole tras refresh
 *   - Forget cache de Spatie al final
 */
class UsersSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->warn('UsersSeeder: no se ejecuta en produccion.');
            return;
        }

        $users = [
            ['name' => 'Auxiliar TI',     'email' => 'auxiliarti@axvos.local',     'username' => 'auxiliarti',     'role' => 'Auxiliar_TI'],
            ['name' => 'Gestor Activos',  'email' => 'gestoractivos@axvos.local',  'username' => 'gestoractivos',  'role' => 'Gestor_Activos'],
            ['name' => 'Gestor General',  'email' => 'gestorgeneral@axvos.local',  'username' => 'gestorgeneral',  'role' => 'Gestor_General'],
            ['name' => 'Aprobador',       'email' => 'aprobador@axvos.local',      'username' => 'aprobador',      'role' => 'Aprobador'],
            ['name' => 'Auditor',         'email' => 'auditor@axvos.local',        'username' => 'auditor',        'role' => 'Auditor'],
        ];

        $defaultPassword = env('DEMO_USERS_PASSWORD', 'Axvos.Demo.2026!');

        foreach ($users as $data) {
            // 1. Resolver rol con guard explicito. Si no existe, error claro.
            $role = Role::where('name', $data['role'])
                ->where('guard_name', 'web')
                ->first();

            if (!$role) {
                throw new \RuntimeException(
                    "Rol '{$data['role']}' no existe en guard 'web'. Ejecuta RolesSeeder antes de UsersSeeder."
                );
            }

            // 2. Crear usuario + asignar rol de forma atomica.
            DB::transaction(function () use ($data, $role, $defaultPassword) {
                $user = User::firstOrCreate(
                    ['email' => $data['email']],
                    [
                        'name'                => $data['name'],
                        'username'            => $data['username'],
                        'password'            => Hash::make($defaultPassword),
                        'email_verified_at'   => now(),
                        'password_changed_at' => now(),
                    ]
                );

                // Idempotente: si ya tiene el rol, no hace nada. Sino, lo asigna.
                if (!$user->hasRole($role->name)) {
                    $user->assignRole($role);
                }

                // 3. Verificar que el pivot realmente quedo escrito.
                $user->unsetRelation('roles')->load('roles');
                if (!$user->hasRole($role->name)) {
                    throw new \RuntimeException(
                        "Fallo al asignar rol '{$role->name}' a usuario '{$data['username']}'. Pivot no persistio."
                    );
                }
            });
        }

        // 4. Limpiar cache de Spatie para que los cambios sean visibles de inmediato.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command->info('Usuarios demo asegurados: ' . count($users));
        $this->command->line('  Password (cambiar en produccion): ' . $defaultPassword);
    }
}
