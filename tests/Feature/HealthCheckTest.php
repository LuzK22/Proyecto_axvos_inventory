<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/up');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'checks' => ['db', 'storage', 'cache', 'queue'],
                'timestamp',
                'version',
            ])
            ->assertJson(['status' => 'ok']);
    }
}
