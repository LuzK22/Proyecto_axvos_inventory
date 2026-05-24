<?php

namespace Tests\Feature\Modules;

use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Status;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRolesAndPermissions;
use Tests\TestCase;

class AssetCrudTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
        // Pre-crear estado Disponible (resolve crea on demand pero por claridad)
        Status::resolve('Disponible');
    }

    public function test_admin_can_create_ti_asset_with_auto_code(): void
    {
        $admin  = $this->makeUser('Admin');
        $branch = Branch::create(['name' => 'Bogotá', 'city' => 'Bogotá', 'active' => true]);
        $type   = AssetType::create([
            'name' => 'Portatil', 'code' => 'POR', 'category' => 'TI', 'active' => true,
        ]);

        $payload = [
            'asset_type_id' => $type->id,
            'brand'         => 'Dell',
            'model'         => 'XPS 15',
            'serial'        => 'SN-AUTO-001',
            'property_type' => 'PROPIO',
            'branch_id'     => $branch->id,
        ];

        $resp = $this->actingAs($admin)
            ->from('/tech/assets/create')
            ->post('/tech/assets', $payload);

        $resp->assertRedirect();
        $this->assertDatabaseHas('assets', [
            'serial'        => 'SN-AUTO-001',
            'internal_code' => 'TI-POR-00001',
        ]);
    }

    public function test_user_without_permission_cannot_create_ti_asset(): void
    {
        $user   = $this->makeUser('Auditor');
        $branch = Branch::create(['name' => 'Bogotá', 'city' => 'Bogotá', 'active' => true]);
        $type   = AssetType::create([
            'name' => 'Portatil', 'code' => 'POR', 'category' => 'TI', 'active' => true,
        ]);

        $resp = $this->actingAs($user)->post('/tech/assets', [
            'asset_type_id' => $type->id,
            'brand' => 'X', 'model' => 'Y', 'serial' => 'NO-PERM-1',
            'property_type' => 'PROPIO', 'branch_id' => $branch->id,
        ]);

        $resp->assertStatus(403);
    }
}
