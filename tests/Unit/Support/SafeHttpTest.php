<?php

namespace Tests\Unit\Support;

use App\Support\SafeHttp;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class SafeHttpTest extends TestCase
{
    public function test_rejects_non_whitelisted_host(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/host no autorizado/i');

        SafeHttp::fetch('https://evil.example.com/file', ['onlyoffice.local']);
    }

    public function test_rejects_non_http_scheme(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/esquema no permitido/i');

        // Usamos un scheme con host válido para llegar a la verificación de scheme.
        SafeHttp::fetch('ftp://example.com/file', ['example.com']);
    }

    public function test_rejects_loopback_ip_when_allow_private_false(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/IP privada\/reservada/i');

        SafeHttp::fetch('http://127.0.0.1:8080/x', ['127.0.0.1']);
    }

    public function test_rejects_private_192_168_when_allow_private_false(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/IP privada\/reservada/i');

        SafeHttp::fetch('http://192.168.1.10/x', ['192.168.1.10']);
    }

    public function test_rejects_invalid_url(): void
    {
        $this->expectException(RuntimeException::class);
        SafeHttp::fetch('not-a-valid-url', ['x']);
    }

    public function test_empty_allowlist_rejects_everything(): void
    {
        $this->expectException(RuntimeException::class);
        SafeHttp::fetch('https://example.com/', []);
    }
}
