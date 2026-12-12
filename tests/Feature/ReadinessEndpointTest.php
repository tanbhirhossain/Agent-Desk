<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ReadinessEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_readiness_endpoint_reports_database_schema_and_driver_status_without_details(): void
    {
        config([
            'cache.default' => 'database',
            'session.driver' => 'database',
            'queue.default' => 'database',
        ]);

        $this->getJson('/readyz')
            ->assertOk()
            ->assertExactJson([
                'service' => 'agentdesk',
                'status' => 'ok',
                'checks' => [
                    'database' => 'ok',
                    'schema' => 'ok',
                    'database_backed_drivers' => 'ok',
                ],
            ]);
    }

    public function test_readiness_endpoint_returns_service_unavailable_for_wrong_drivers(): void
    {
        config([
            'cache.default' => 'array',
            'session.driver' => 'array',
            'queue.default' => 'sync',
        ]);

        $this->getJson('/readyz')
            ->assertStatus(503)
            ->assertExactJson([
                'service' => 'agentdesk',
                'status' => 'degraded',
                'checks' => [
                    'database' => 'ok',
                    'schema' => 'ok',
                    'database_backed_drivers' => 'failed',
                ],
            ]);
    }
}
