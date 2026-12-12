<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;

final class ResolveTenantContext
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();
        $routeTenant = $request->route('tenant');

        if (! $user instanceof User) {
            abort(404);
        }

        $tenantId = match (true) {
            $routeTenant instanceof Tenant => (int) $routeTenant->getKey(),
            is_string($routeTenant) && ctype_digit($routeTenant) => (int) $routeTenant,
            is_string($routeTenant) => Tenant::query()->where('slug', $routeTenant)->value('id'),
            default => null,
        };

        if (! is_numeric($tenantId) || (int) $tenantId < 1) {
            abort(404);
        }

        $isActiveMember = $user->tenants()
            ->where('tenants.id', (int) $tenantId)
            ->wherePivot('status', 'active')
            ->exists();

        abort_unless($isActiveMember, 404);

        return $this->context->run((int) $tenantId, fn () => $next($request));
    }
}
