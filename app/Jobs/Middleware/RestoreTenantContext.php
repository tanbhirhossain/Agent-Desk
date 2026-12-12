<?php

declare(strict_types=1);

namespace App\Jobs\Middleware;

use App\Tenancy\TenantContext;
use Closure;

final class RestoreTenantContext
{
    public function __construct(private readonly int $tenantId) {}

    public function handle(object $job, Closure $next): mixed
    {
        return app(TenantContext::class)->run(
            $this->tenantId,
            fn () => $next($job),
        );
    }
}
