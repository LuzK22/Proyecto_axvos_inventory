<?php

namespace Tests\Feature\Modules;

use App\Models\Branch;
use App\Models\Collaborator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\SeedsRolesAndPermissions;
use Tests\TestCase;

class CollaboratorCrudTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
    }

    public function test_admin_creates_collaborator_and_document_is_encrypted_in_db(): void
    {
        $admin  = $this->makeUser('Admin');
        $branch = Branch::create(['name' => 'Bogotá', 'city' => 'Bogotá', 'active' => true]);

        $resp = $this->actingAs($admin)->post('/collaborators', [
            'full_name'         => 'Juan Test',
            'document'          => '12345678',
            'modalidad_trabajo' => 'presencial',
            'branch_id'         => $branch->id,
        ]);

        $resp->assertRedirect();

        $rawDocument = DB::table('collaborators')->where('full_name', 'Juan Test')->value('document');
        $this->assertNotNull($rawDocument);
        $this->assertNotSame('12345678', $rawDocument, 'El documento debe estar cifrado en DB.');

        $c = Collaborator::where('full_name', 'Juan Test')->first();
        $this->assertSame('12345678', $c->document, 'El accessor debe descifrar.');

        // El hash determinístico debe estar poblado
        $this->assertNotEmpty($c->document_hash);
    }
}
