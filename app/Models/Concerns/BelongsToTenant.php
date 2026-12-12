<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Tenancy\TenantContext;
use App\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Model;
use LogicException;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::saving(function (Model $model): void {
            $tenantId = app(TenantContext::class)->requireTenantId();

            if ($model->exists) {
                $originalTenantId = (int) $model->getRawOriginal('tenant_id');

                if ($originalTenantId !== $tenantId || $model->isDirty('tenant_id')) {
                    throw new LogicException('A tenant-owned record cannot be moved outside its tenant context.');
                }

                return;
            }

            // Ignore any submitted tenant_id; the active context is authoritative.
            $model->setAttribute('tenant_id', $tenantId);
        });
    }
}
