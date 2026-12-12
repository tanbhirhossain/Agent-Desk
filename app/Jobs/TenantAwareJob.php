<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Jobs\Middleware\RestoreTenantContext;
use App\Tenancy\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

abstract class TenantAwareJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tenantId;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId ?? app(TenantContext::class)->requireTenantId();
    }

    /** @return array<int, RestoreTenantContext> */
    public function middleware(): array
    {
        return [new RestoreTenantContext($this->tenantId)];
    }
}
