<?php

namespace Tests\Feature\Security;

use App\Models\Acta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRolesAndPermissions;
use Tests\TestCase;

class OnlyOfficeCallbackTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
        config(['onlyoffice.jwt_secret' => 'test-jwt-secret-very-secret']);
    }

    private function newActa(): Acta
    {
        $admin      = $this->makeUser('Admin');
        $collab     = $this->makeCollaborator();
        $assignment = $this->makeAssignment($admin->id, $collab);
        return $this->makeActa($assignment, 'OO-' . uniqid());
    }

    private function encodeJwt(array $payload, string $secret): string
    {
        $b64 = fn(string $d) => rtrim(strtr(base64_encode($d), '+/', '-_'), '=');
        $header = $b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body   = $b64(json_encode($payload));
        $sig    = $b64(hash_hmac('sha256', "{$header}.{$body}", $secret, true));
        return "{$header}.{$body}.{$sig}";
    }

    public function test_callback_without_jwt_returns_401_when_secret_configured(): void
    {
        $acta = $this->newActa();

        $resp = $this->postJson(route('actas.excel.onlyoffice.callback', $acta), [
            'status' => 1,
        ]);

        $resp->assertStatus(401);
        $resp->assertExactJson(['error' => 1]);
    }

    public function test_callback_with_invalid_jwt_returns_401(): void
    {
        $acta = $this->newActa();

        $badJwt = $this->encodeJwt(['exp' => time() + 3600], 'WRONG_SECRET');

        $resp = $this->postJson(route('actas.excel.onlyoffice.callback', $acta), [
            'status' => 1,
            'token'  => $badJwt,
        ]);

        $resp->assertStatus(401);
    }

    public function test_callback_with_valid_jwt_status_1_returns_zero(): void
    {
        $acta = $this->newActa();

        $jwt = $this->encodeJwt(
            ['exp' => time() + 3600, 'payload' => 'ok'],
            'test-jwt-secret-very-secret'
        );

        $resp = $this->postJson(route('actas.excel.onlyoffice.callback', $acta), [
            'status' => 1, // user joined editor — no save action
            'token'  => $jwt,
        ]);

        $resp->assertOk();
        $resp->assertExactJson(['error' => 0]);
    }
}
