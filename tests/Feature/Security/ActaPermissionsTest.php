<?php

namespace Tests\Feature\Security;

use App\Models\Acta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRolesAndPermissions;
use Tests\TestCase;

class ActaPermissionsTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
    }

    private function newActa(): Acta
    {
        $admin      = $this->makeUser('Admin');
        $collab     = $this->makeCollaborator();
        $assignment = $this->makeAssignment($admin->id, $collab);
        return $this->makeActa($assignment, 'PERM-' . uniqid());
    }

    public function test_user_without_actas_view_cannot_show_acta(): void
    {
        $acta = $this->newActa();
        $branchId = $acta->assignment->collaborator->branch_id;
        $user = $this->makeUser(null, ['branch_id' => $branchId]); // sin rol → sin actas.view

        $resp = $this->actingAs($user)->get(route('actas.show', $acta));
        $resp->assertStatus(403);
    }

    public function test_user_without_actas_view_cannot_list_actas(): void
    {
        $user = $this->makeUser();
        $resp = $this->actingAs($user)->get(route('actas.index'));
        $resp->assertStatus(403);
    }

    public function test_auditor_with_actas_view_can_show_but_not_void(): void
    {
        $acta = $this->newActa();
        $auditor = $this->makeUser('Auditor'); // tiene actas.view, no actas.manage

        $this->actingAs($auditor)->get(route('actas.show', $acta))->assertOk();

        $resp = $this->actingAs($auditor)->patch(route('actas.void', $acta));
        $resp->assertStatus(403);
    }

    public function test_admin_can_void_acta(): void
    {
        $acta = $this->newActa();
        $admin = $this->makeUser('Admin');

        $this->actingAs($admin)->patch(route('actas.void', $acta));
        $acta->refresh();
        $this->assertSame(Acta::STATUS_ANULADA, $acta->status);
    }
}
