<?php

namespace Tests\Unit\Models;

use App\Models\Collaborator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollaboratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_compute_document_hash_is_deterministic(): void
    {
        $h1 = Collaborator::computeDocumentHash('12345678');
        $h2 = Collaborator::computeDocumentHash('12345678');
        $h3 = Collaborator::computeDocumentHash(' 12345678 '); // trim

        $this->assertSame($h1, $h2);
        $this->assertSame($h1, $h3, 'computeDocumentHash debe trimear espacios.');
    }

    public function test_different_documents_produce_different_hashes(): void
    {
        $a = Collaborator::computeDocumentHash('111');
        $b = Collaborator::computeDocumentHash('222');
        $this->assertNotSame($a, $b);
    }

    public function test_document_accessor_encrypts_and_decrypts(): void
    {
        $branch = \App\Models\Branch::create(['name' => 'Bogotá', 'city' => 'Bogotá', 'active' => true]);
        $c = Collaborator::create([
            'full_name' => 'Test',
            'document'  => '99887766',
            'modalidad_trabajo' => 'presencial',
            'branch_id' => $branch->id,
            'active'    => true,
        ]);

        // Lectura del modelo: descifrado
        $this->assertSame('99887766', $c->fresh()->document);

        // Lectura cruda DB: cifrado (no contiene el texto)
        $raw = \DB::table('collaborators')->where('id', $c->id)->value('document');
        $this->assertNotSame('99887766', $raw);
    }
}
