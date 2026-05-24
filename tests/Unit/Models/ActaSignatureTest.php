<?php

namespace Tests\Unit\Models;

use App\Models\ActaSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActaSignatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_token_is_valid_when_not_expired(): void
    {
        $sig = new ActaSignature([
            'token'            => 'abc',
            'token_expires_at' => now()->addDay(),
        ]);
        $this->assertTrue($sig->isTokenValid());
    }

    public function test_token_is_invalid_when_expired(): void
    {
        $sig = new ActaSignature([
            'token'            => 'abc',
            'token_expires_at' => now()->subDay(),
        ]);
        // El cast 'datetime' aplica al setter; forzamos asignación directa
        $sig->token_expires_at = now()->subDay();
        $this->assertFalse($sig->isTokenValid());
    }

    public function test_token_is_invalid_when_null(): void
    {
        $sig = new ActaSignature(['token' => null]);
        $this->assertFalse($sig->isTokenValid());
    }

    public function test_is_signed_returns_true_only_when_signed_at_set(): void
    {
        $unsigned = new ActaSignature(['signed_at' => null]);
        $this->assertFalse($unsigned->isSigned());

        $signed = new ActaSignature();
        $signed->signed_at = now();
        $this->assertTrue($signed->isSigned());
    }

    public function test_generate_token_returns_48_hex_chars(): void
    {
        $token = ActaSignature::generateToken();
        $this->assertSame(48, strlen($token));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{48}$/', $token);
    }
}
