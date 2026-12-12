<?php

declare(strict_types=1);

namespace App\Models;

use App\Database\Eloquent\TenantOwnedBuilder;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

abstract class TenantOwnedModel extends Model
{
    use BelongsToTenant;

    /**
     * @param  QueryBuilder  $query
     * @return TenantOwnedBuilder<static>
     */
    public function newEloquentBuilder($query): TenantOwnedBuilder
    {
        /** @var TenantOwnedBuilder<static> $builder */
        $builder = new TenantOwnedBuilder($query);

        return $builder;
    }
}
