<?php

namespace Tests\Feature\Security;

use App\Models\ActaSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRolesAndPermissions;
use Tests\TestCase;

class SignatureEndpointTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
    }

    private function makeSignature(): ActaSignature
    {
        $admin      = $this->makeUser('Admin');
        $collab     = $this->makeCollaborator();
        $assignment = $this->makeAssignment($admin->id, $collab);
        $acta       = $this->makeActa($assignment);

        return ActaSignature::createCollaboratorSignature($acta, 'Pedro Test', 'pedro@example.com', 7);
    }

    public function test_invalid_signature_data_format_is_rejected(): void
    {
        $sig = $this->makeSignature();

        $resp = $this->postJson('/sign/' . $sig->token, [
            'signature_type' => 'drawn',
            'signature_data' => 'NOT_A_DATA_URI',
        ]);

        $resp->assertStatus(422);
    }

    public function test_signature_data_too_large_is_rejected(): void
    {
        $sig = $this->makeSignature();

        $huge = 'data:image/png;base64,' . str_repeat('A', 600000);
        $resp = $this->postJson('/sign/' . $sig->token, [
            'signature_type' => 'drawn',
            'signature_data' => $huge,
        ]);

        $resp->assertStatus(422);
    }

    public function test_token_invalidated_after_successful_sign(): void
    {
        $sig = $this->makeSignature();

        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGNgYGBgAAAABQABXvMqOgAAAABJRU5ErkJggg==';

        $resp1 = $this->postJson('/sign/' . $sig->token, [
            'signature_type' => 'drawn',
            'signature_data' => $tinyPng,
        ]);
        $resp1->assertOk();

        // Segundo intento con mismo token: debe rechazarse (ya firmado)
        $resp2 = $this->postJson('/sign/' . $sig->token, [
            'signature_type' => 'drawn',
            'signature_data' => $tinyPng,
        ]);
        $resp2->assertStatus(422);

        $sig->refresh();
        $this->assertNotNull($sig->signed_at);
        $this->assertTrue($sig->token_expires_at->isPast());
    }

    public function test_throttle_blocks_after_10_requests_per_minute(): void
    {
        $sig = $this->makeSignature();

        $hits = 0;
        $blocked = false;
        for ($i = 0; $i < 15; $i++) {
            $resp = $this->postJson('/sign/' . $sig->token, [
                'signature_type' => 'drawn',
                'signature_data' => 'BAD',
            ]);
            $hits++;
            if ($resp->getStatusCode() === 429) {
                $blocked = true;
                break;
            }
        }

        $this->assertTrue($blocked, "El throttle debió haber bloqueado en menos de 15 requests, hizo {$hits}.");
    }
}
