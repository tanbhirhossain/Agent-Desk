<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class ReadinessController
{
    /** @var list<string> */
    private const REQUIRED_TABLES = [
        'cache',
        'cache_locks',
        'failed_jobs',
        'job_batches',
        'jobs',
        'migrations',
        'password_reset_tokens',
        'sessions',
        'tenant_user',
        'tenants',
        'users',
        'workspaces',
    ];

    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => 'failed',
            'schema' => 'failed',
            'database_backed_drivers' => $this->usesDatabaseBackedDrivers() ? 'ok' : 'failed',
        ];

        try {
            DB::select('select 1');
            $checks['database'] = 'ok';

            $missingTables = array_filter(
                self::REQUIRED_TABLES,
                fn (string $table): bool => ! Schema::hasTable($table),
            );
            $checks['schema'] = $missingTables === [] ? 'ok' : 'failed';
        } catch (Throwable) {
            // Keep connection details and exception payloads out of this unauthenticated probe.
        }

        $ready = ! in_array('failed', $checks, true);

        return response()->json([
            'service' => 'agentdesk',
            'status' => $ready ? 'ok' : 'degraded',
            'checks' => $checks,
        ], $ready ? 200 : 503);
    }

    private function usesDatabaseBackedDrivers(): bool
    {
        return config('cache.default') === 'database'
            && config('session.driver') === 'database'
            && config('queue.default') === 'database';
    }
}
