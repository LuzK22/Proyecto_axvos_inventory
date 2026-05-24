<?php

namespace Tests\Feature\Modules;

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Assignment;
use App\Models\AssignmentAsset;
use App\Models\Branch;
use App\Models\Collaborator;
use App\Models\Status;
use App\Services\Inventory\AssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Test del servicio de asignación a bajo nivel — evita acoplarse a payloads HTTP
 * complejos del controller (que requiere muchos campos).
 */
class AssignmentFlowTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
    }

    public function test_assign_and_partial_return_updates_status(): void
    {
        $admin  = $this->makeUser('Admin');
        $this->actingAs($admin);

        $branch = Branch::create(['name' => 'Test', 'city' => 'Bogotá', 'active' => true]);
        $collab = Collaborator::create([
            'full_name' => 'Recipient', 'document' => '88888888',
            'modalidad_trabajo' => 'presencial', 'branch_id' => $branch->id, 'active' => true,
        ]);
        $type = AssetType::create([
            'name' => 'Portatil', 'code' => 'POR', 'category' => 'TI', 'active' => true,
        ]);
        $disp = Status::resolve('Disponible');

        $assets = collect(['SN-A', 'SN-B'])->map(fn($sn) => Asset::create([
            'internal_code' => 'TI-POR-0000' . substr($sn, -1),
            'asset_type_id' => $type->id,
            'brand'  => 'D', 'model' => 'X', 'serial' => $sn,
            'property_type' => 'PROPIO', 'status_id' => $disp->id, 'branch_id' => $branch->id,
        ]));

        $assignment = Assignment::create([
            'collaborator_id'  => $collab->id,
            'destination_type' => 'collaborator',
            'asset_category'   => 'TI',
            'assigned_by'      => $admin->id,
            'assignment_date'  => now()->toDateString(),
            'status'           => 'activa',
        ]);

        $svc = app(AssignmentService::class);
        $svc->attachAssets($assignment, $assets->pluck('id')->all(), 'TI');

        $this->assertSame(2, AssignmentAsset::where('assignment_id', $assignment->id)->count());

        // Devolución parcial: solo el primero
        $svc->releaseAssets(
            $assignment,
            [$assets->first()->id],
            'asset_ids',
            'Devolución parcial test',
            $admin->id
        );

        $this->assertSame(
            1,
            AssignmentAsset::where('assignment_id', $assignment->id)->whereNull('returned_at')->count()
        );

        $assignment->refreshStatus();
        $this->assertSame('activa', $assignment->fresh()->status, 'Aún hay 1 activo pendiente.');
    }
}
