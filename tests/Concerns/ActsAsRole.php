<?php

namespace Tests\Concerns;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Helper para autenticar como un usuario con un rol concreto.
 *
 * Asume que el TestCase ya seedeó roles+permisos (ver Tests\SeedsRolesAndPermissions).
 */
trait ActsAsRole
{
    /**
     * Crea un usuario, le asigna el rol indicado, le añade permisos extra y lo autentica.
     */
    protected function actingAsRole(string $role, array $extraPerms = []): User
    {
        // Permitimos reuso del helper makeUser del trait SeedsRolesAndPermissions si está presente.
        $user = method_exists($this, 'makeUser')
            ? $this->makeUser($role)
            : User::factory()->create()->assignRole($role);

        foreach ($extraPerms as $perm) {
            // Crea el permiso si no existe (los tests pueden inventar permisos ad-hoc).
            Permission::findOrCreate($perm, 'web');
            $user->givePermissionTo($perm);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user);

        return $user;
    }
}
