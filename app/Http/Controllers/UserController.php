<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | GESTION DE USUARIOS  CRUD completo
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $query = User::with(['roles', 'branch'])->orderBy('name');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('username', 'like', "%{$q}%");
            });
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', fn($r) => $r->where('name', $request->role));
        }

        $users    = $query->paginate(20)->withQueryString();
        $roles    = Role::where('guard_name', 'web')->orderBy('name')->get();
        $branches = Branch::where('active', true)->orderBy('name')->get();

        return view('users.index', compact('users', 'roles', 'branches'));
    }

    public function create()
    {
        $roles    = Role::where('guard_name', 'web')->orderBy('name')->get();
        $branches = Branch::where('active', true)->orderBy('name')->get();
        return view('users.create', compact('roles', 'branches'));
    }

    /**
     * Crea el usuario y le asigna el rol de forma atomica.
     *
     * Clave del fix: todo sucede dentro de DB::transaction. Si assignRole falla
     * o el pivot model_has_roles no queda escrito, la creacion del usuario se
     * revierte. Asi nunca existe un User "huerfano" sin rol.
     */
    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name'                => $data['name'],
                'email'               => $data['email'],
                'username'            => $data['username'],
                'password'            => Hash::make($data['password']),
                'branch_id'           => $data['branch_id'] ?? null,
                'email_verified_at'   => now(),
                'password_changed_at' => now(),
            ]);

            $this->syncUserRole($user, $data['role']);

            return $user;
        });

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->withProperties([
                'rol'      => $request->validated('role'),
                'email'    => $user->email,
                'sucursal' => $user->branch?->name,
            ])
            ->log("Usuario '{$user->name}' creado con rol " . $request->validated('role'));

        return redirect()->route('users.index')
            ->with('success', "Usuario '{$user->name}' creado correctamente.");
    }

    public function edit(User $user)
    {
        $roles    = Role::where('guard_name', 'web')->orderBy('name')->get();
        $branches = Branch::where('active', true)->orderBy('name')->get();
        return view('users.edit', compact('user', 'roles', 'branches'));
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        // Sprint 2: UserPolicy bloquea escalada de privilegios.
        $this->authorize('update', $user);

        $data = $request->validated();
        $rolAnterior = $user->roles->first()?->name ?? 'Sin rol';

        DB::transaction(function () use ($user, $data) {
            $fields = [
                'name'      => $data['name'],
                'email'     => $data['email'],
                'username'  => $data['username'],
                'branch_id' => $data['branch_id'] ?? null,
            ];

            if (!empty($data['password'])) {
                $fields['password']            = Hash::make($data['password']);
                $fields['password_changed_at'] = now();
            }

            $user->update($fields);

            $this->syncUserRole($user, $data['role']);
        });

        $props = ['email' => $user->email];
        if ($rolAnterior !== $data['role']) {
            $props['rol_anterior'] = $rolAnterior;
            $props['rol_nuevo']    = $data['role'];
        }
        if (!empty($data['password'])) {
            $props['password_cambiada'] = true;
        }

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->withProperties($props)
            ->log(
                $rolAnterior !== $data['role']
                    ? "Rol de '{$user->name}' cambiado: {$rolAnterior} -> {$data['role']}"
                    : "Usuario '{$user->name}' actualizado"
            );

        return redirect()->route('users.index')
            ->with('success', "Usuario '{$user->name}' actualizado correctamente.");
    }

    /**
     * Revoca todas las sesiones activas del usuario.
     */
    public function revokeAllSessions(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Usa "Cerrar sesion" para terminar tu propia sesion.');
        }

        DB::table('sessions')->where('user_id', $user->id)->delete();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->withProperties(['action' => 'revoke_sessions'])
            ->log("Sesiones revocadas para {$user->name}");

        return back()->with('success', "Todas las sesiones de '{$user->name}' han sido cerradas.");
    }

    public function unlock(User $user)
    {
        $user->unlock();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->log("Cuenta desbloqueada manualmente para {$user->name}");

        return back()->with('success', "La cuenta de '{$user->name}' ha sido desbloqueada.");
    }

    public function destroy(User $user)
    {
        // Sprint 2: UserPolicy impide auto-borrado y bloquea borrar a iguales/superiores.
        $this->authorize('delete', $user);

        if ($user->id === auth()->id()) {
            return back()->withErrors(['No puedes eliminar tu propia cuenta.']);
        }

        if ($user->hasRole('Admin')) {
            $adminCount = User::role('Admin')->count();
            if ($adminCount <= 1) {
                return back()->withErrors(['No puedes eliminar el ultimo administrador del sistema.']);
            }
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('users.index')
            ->with('success', "Usuario '{$name}' eliminado.");
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS privados
    |--------------------------------------------------------------------------
    */

    /**
     * Sincroniza el rol del usuario de forma robusta.
     *
     *  - Resuelve el rol por nombre+guard (evita asignar un rol de otro guard).
     *  - Usa syncRoles (reemplaza roles existentes por exactamente uno).
     *  - Limpia el cache de permisos de Spatie para que el middleware vea el cambio
     *    en el siguiente request sin esperar a TTL.
     *  - Verifica el pivot model_has_roles. Si no quedo, lanza excepcion y la
     *    transaccion de arriba hace rollback.
     */
    private function syncUserRole(User $user, string $roleName): void
    {
        $role = Role::where('name', $roleName)
            ->where('guard_name', 'web')
            ->firstOrFail();

        $user->syncRoles([$role]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user->unsetRelation('roles')->load('roles');

        if (!$user->hasRole($role->name)) {
            throw new \RuntimeException(
                "No se pudo asignar el rol '{$role->name}' al usuario '{$user->username}'. " .
                'Revisa guards y cache de Spatie.'
            );
        }
    }
}
