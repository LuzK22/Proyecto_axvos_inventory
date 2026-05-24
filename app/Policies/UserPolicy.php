<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * UserPolicy — Sprint 2 segregacion de roles + anti-escalada de privilegios.
 *
 * Reglas:
 *  - Admin puede todo.
 *  - Un usuario nunca puede asignar/modificar a otro con un rol >= al propio.
 *  - Un usuario no puede borrarse a si mismo.
 */
class UserPolicy
{
    use HandlesAuthorization;

    /** Jerarquia de roles (mayor = mas privilegios). */
    private const ROLE_RANK = [
        'Admin'             => 100,
        'Gestor_General'    => 80,
        'Aprobador'         => 70,
        'Auditor'           => 60,
        'Auxiliar_TI'       => 40,
        'Auxiliar_Activos'  => 40,
    ];

    private function rank(User $user): int
    {
        $max = 0;
        foreach ($user->getRoleNames() as $role) {
            $max = max($max, self::ROLE_RANK[$role] ?? 0);
        }
        return $max;
    }

    public function viewAny(User $actor): bool
    {
        return $actor->hasAnyRole(['Admin', 'Gestor_General', 'Auditor']);
    }

    public function view(User $actor, User $target): bool
    {
        if ($actor->hasRole('Admin')) {
            return true;
        }
        return $actor->id === $target->id
            || $actor->hasAnyRole(['Gestor_General', 'Auditor']);
    }

    public function create(User $actor): bool
    {
        return $actor->hasRole('Admin');
    }

    public function update(User $actor, User $target): bool
    {
        if ($actor->hasRole('Admin')) {
            return true;
        }

        // Anti-escalada: no se puede tocar a alguien con rango >= al propio.
        return $this->rank($actor) > $this->rank($target);
    }

    public function delete(User $actor, User $target): bool
    {
        // Nunca borrarse a si mismo.
        if ($actor->id === $target->id) {
            return false;
        }

        if ($actor->hasRole('Admin')) {
            return true;
        }

        return $this->rank($actor) > $this->rank($target);
    }
}
