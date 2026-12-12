<?php

declare(strict_types=1);

namespace App\Tenancy;

use Closure;
use InvalidArgumentException;
use LogicException;

final class TenantContext
{
    private ?int $tenantId = null;

    public function tenantId(): ?int
    {
        return $this->tenantId;
    }

    public function requireTenantId(): int
    {
        return $this->tenantId ?? throw new LogicException('A tenant context is required.');
    }

    /**
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function run(int $tenantId, Closure $callback): mixed
    {
        if ($tenantId < 1) {
            throw new InvalidArgumentException('The tenant ID must be a positive integer.');
        }

        $previousTenantId = $this->tenantId;
        $this->tenantId = $tenantId;

        try {
            return $callback();
        } finally {
            $this->tenantId = $previousTenantId;
        }
    }
}
