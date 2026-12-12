<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class HealthEndpointTest extends TestCase
{
    public function test_health_endpoint_returns_operational_status(): void
    {
        $this->getJson('/healthz')
            ->assertOk()
            ->assertExactJson([
                'service' => 'agentdesk',
                'status' => 'ok',
            ]);
    }
}
