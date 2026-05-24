<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\SeedsRolesAndPermissions;
use Tests\TestCase;

class BackupDownloadTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
        Storage::fake('local');
    }

    public function test_path_traversal_attempts_return_404(): void
    {
        $admin = $this->makeUser('Admin');

        foreach ([
            '../../etc/passwd',
            '..%2F..%2Fetc%2Fpasswd',
            'backup-../x.zip',
            'malicious.zip',
            '/etc/passwd',
            'backup-..%2F..%2Fetc.zip',
        ] as $bad) {
            $resp = $this->actingAs($admin)->get('/admin/backup/download/' . $bad);
            $this->assertSame(
                404,
                $resp->getStatusCode(),
                "Filename '{$bad}' debió devolver 404, devolvió {$resp->getStatusCode()}"
            );
        }
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $resp = $this->get('/admin/backup/download/backup-test.zip');

        // Sin auth → redirect a login (302) o 401 según middleware.
        $this->assertContains($resp->getStatusCode(), [302, 401]);
    }
}
