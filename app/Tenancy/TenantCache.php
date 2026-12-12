<?php

declare(strict_types=1);

namespace App\Tenancy;

use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

final class TenantCache
{
    public function __construct(private readonly TenantContext $context) {}

    public function put(string $key, mixed $value, int $seconds = 3600): bool
    {
        if ($seconds < 1) {
            throw new InvalidArgumentException('Cache TTL must be at least one second.');
        }

        return Cache::store('database')->put($this->cacheKey($key), $value, $seconds);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return Cache::store('database')->get($this->cacheKey($key), $default);
    }

    public function forget(string $key): bool
    {
        return Cache::store('database')->forget($this->cacheKey($key));
    }

    private function cacheKey(string $key): string
    {
        if ($key === '' || str_contains($key, "\0")) {
            throw new InvalidArgumentException('A non-empty cache key without null bytes is required.');
        }

        return 'agentdesk:tenant:'.$this->context->requireTenantId().':'.$key;
    }
}
