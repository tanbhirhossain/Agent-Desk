<?php

declare(strict_types=1);

namespace App\Tenancy;

use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

final class TenantStorage
{
    public function put(string $path, string $contents): bool
    {
        return Storage::disk()->put($this->tenantPath($path), $contents, ['visibility' => 'private']);
    }

    public function get(string $path): string
    {
        $contents = Storage::disk()->get($this->tenantPath($path));

        if (! is_string($contents)) {
            throw new RuntimeException('The requested tenant file could not be read.');
        }

        return $contents;
    }

    public function exists(string $path): bool
    {
        return Storage::disk()->exists($this->tenantPath($path));
    }

    public function delete(string $path): bool
    {
        return Storage::disk()->delete($this->tenantPath($path));
    }

    private function tenantPath(string $path): string
    {
        $tenantId = app(TenantContext::class)->requireTenantId();
        $normalizedPath = str_replace('\\', '/', $path);

        if (
            $normalizedPath === ''
            || str_contains($normalizedPath, "\0")
            || str_starts_with($normalizedPath, '/')
            || preg_match('/^[A-Za-z]:/', $normalizedPath) === 1
        ) {
            throw new InvalidArgumentException('Tenant file paths must be non-empty relative paths.');
        }

        $segments = explode('/', $normalizedPath);

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new InvalidArgumentException('Tenant file paths cannot contain empty or traversal segments.');
            }
        }

        return 'tenants/'.$tenantId.'/'.implode('/', $segments);
    }
}
