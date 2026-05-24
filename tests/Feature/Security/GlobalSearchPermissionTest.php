<?php

namespace Tests\Feature\Security;

use App\Models\Collaborator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRolesAndPermissions;
use Tests\TestCase;

class GlobalSearchPermissionTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
    }

    public function test_user_without_collaborators_view_sees_no_collaborators_in_results(): void
    {
        // Crear colaborador "Pedro Match" en DB.
        $this->makeCollaborator(null, ['full_name' => 'Pedro Match', 'document' => '99999999']);

        // Aprobador NO tiene permiso collaborators.view (rol Aprobador del seeder).
        // Pero sí tiene auth + ve dashboard. Vamos a usar Auditor que tampoco.
        // En realidad Auditor SÍ tiene 'collaborators.view'. Aprobador SÍ también.
        // Creamos un usuario sin rol para garantizar negativa.
        $user = $this->makeUser(); // sin rol — sin permisos

        $resp = $this->actingAs($user)->getJson('/search/global?q=Pedro');

        $resp->assertOk();
        $this->assertSame([], $resp->json('results.collaborators'));
    }

    public function test_user_without_users_manage_sees_no_users_in_results(): void
    {
        $auditor = $this->makeUser('Auditor'); // sin users.manage

        $resp = $this->actingAs($auditor)->getJson('/search/global?q=' . urlencode($auditor->name));

        $resp->assertOk();
        $this->assertSame([], $resp->json('results.users'));
    }

    public function test_admin_sees_collaborators_and_users(): void
    {
        $this->makeCollaborator(null, ['full_name' => 'Pedro Match', 'document' => '99999998']);

        $admin = $this->makeUser('Admin');

        $resp = $this->actingAs($admin)->getJson('/search/global?q=Pedro');

        $resp->assertOk();
        $this->assertNotEmpty($resp->json('results.collaborators'));
    }
}
