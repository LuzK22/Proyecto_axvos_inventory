<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRolesAndPermissions;
use Tests\TestCase;

class AssetIdorTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
    }

    public function test_ti_route_on_otro_asset_returns_404(): void
    {
        $admin = $this->makeUser('Admin');
        $type  = $this->makeAssetType('OTRO', 'SIL', 'Silla');
        $asset = $this->makeAsset($type);

        $resp = $this->actingAs($admin)->get('/tech/assets/' . $asset->id);
        $resp->assertStatus(404);
    }

    public function test_otro_route_on_ti_asset_returns_404(): void
    {
        $admin = $this->makeUser('Admin');
        $type  = $this->makeAssetType('TI', 'POR', 'Portatil');
        $asset = $this->makeAsset($type);

        $resp = $this->actingAs($admin)->get('/assets/' . $asset->id);
        $resp->assertStatus(404);
    }
}
