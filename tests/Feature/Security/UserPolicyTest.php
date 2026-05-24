<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Sprint 3 — Cobertura UserPolicy (Sprint 2 anti-escalada).
 */
class UserPolicyTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
    }

    public function test_non_admin_cannot_update_admin(): void
    {
        $policy  = new UserPolicy();
        $gestor  = $this->makeUser('Gestor_General');
        $admin   = $this->makeUser('Admin');

        $this->assertFalse($policy->update($gestor, $admin));
    }

    public function test_user_cannot_delete_themselves(): void
    {
        $policy = new UserPolicy();
        $admin  = $this->makeUser('Admin');

        $this->assertFalse($policy->delete($admin, $admin));
    }

    public function test_admin_can_update_any_user(): void
    {
        $policy = new UserPolicy();
        $admin  = $this->makeUser('Admin');
        $aux    = $this->makeUser('Auxiliar_TI');

        $this->assertTrue($policy->update($admin, $aux));
    }

    public function test_non_admin_cannot_update_peer_with_same_rank(): void
    {
        $policy = new UserPolicy();
        $aux1   = $this->makeUser('Auxiliar_TI');
        $aux2   = $this->makeUser('Auxiliar_TI'); // mismo rango (40)

        // No mayor estricto -> rechazo (anti-escalada).
        $this->assertFalse($policy->update($aux1, $aux2));
    }

    public function test_destroy_endpoint_blocks_self_delete(): void
    {
        $admin = $this->makeUser('Admin');

        // Crear segundo Admin para evitar el bloqueo "último admin".
        $this->makeUser('Admin');

        $resp = $this->actingAs($admin)->delete('/admin/users/' . $admin->id);

        // Policy devuelve 403 antes de cualquier otra validación.
        $resp->assertStatus(403);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
