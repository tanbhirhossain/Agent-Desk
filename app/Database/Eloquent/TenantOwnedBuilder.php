<?php

declare(strict_types=1);

namespace App\Database\Eloquent;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use LogicException;

/**
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
final class TenantOwnedBuilder extends Builder
{
    /**
     * @param  array<string, mixed>  $values
     * @return int<0, max>
     */
    public function update(array $values): int
    {
        $this->assertNoTenantMutation($values);

        return parent::update($values);
    }

    /**
     * @param  array<array-key, mixed>  $values
     */
    public function insert(array $values): bool
    {
        return $this->toBase()->insert($this->tenantRows($values));
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return int<0, max>
     */
    public function insertOrIgnore(array $values): int
    {
        return $this->toBase()->insertOrIgnore($this->tenantRows($values));
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @param  array<int, string>  $returning
     * @return Collection<int, object>
     */
    public function insertOrIgnoreReturning(
        array $values,
        array $returning = ['*'],
        array|string|null $uniqueBy = null,
    ): Collection {
        return $this->toBase()->insertOrIgnoreReturning($this->tenantRows($values), $returning, $uniqueBy);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function insertGetId(array $values, $sequence = null): int
    {
        $rows = $this->tenantRows($values);

        if (count($rows) !== 1) {
            throw new InvalidArgumentException('insertGetId accepts exactly one tenant-owned row.');
        }

        return $this->toBase()->insertGetId($rows[0], $sequence);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @param  array|string  $uniqueBy
     * @param  array<int, string>|null  $update
     * @return int<0, max>
     */
    public function upsert(array $values, $uniqueBy, $update = null): int
    {
        $rows = $this->tenantRows($values);

        if ($rows === []) {
            return 0;
        }

        $uniqueColumns = is_array($uniqueBy) ? $uniqueBy : [$uniqueBy];

        if (! $this->containsTenantColumn($uniqueColumns)) {
            throw new LogicException('Tenant-owned upserts must include tenant_id in their unique columns.');
        }

        if ($update === null) {
            $update = array_values(array_filter(
                array_keys($rows[0]),
                fn (string|int $column): bool => ! $this->isTenantColumn((string) $column),
            ));
        }

        $this->assertNoTenantColumnInList($update);

        return parent::upsert($rows, $uniqueBy, $update);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>|Closure(bool): array<string, mixed>  $values
     */
    public function updateOrInsert(array $attributes, array|Closure $values = []): bool
    {
        $this->assertTenantValue($attributes);
        $attributes['tenant_id'] = $this->tenantId();

        if ($values instanceof Closure) {
            $callback = $values;
            $values = function (bool $exists) use ($callback): array {
                $resolvedValues = $callback($exists);

                $this->assertNoTenantMutation($resolvedValues);

                return $resolvedValues;
            };
        } else {
            $this->assertNoTenantMutation($values);
        }

        return $this->toBase()->updateOrInsert($attributes, $values);
    }

    public function increment($column, $amount = 1, array $extra = []): int
    {
        $this->assertNotTenantColumn((string) $column);
        $this->assertNoTenantMutation($extra);

        return parent::increment($column, $amount, $extra);
    }

    public function decrement($column, $amount = 1, array $extra = []): int
    {
        $this->assertNotTenantColumn((string) $column);
        $this->assertNoTenantMutation($extra);

        return parent::decrement($column, $amount, $extra);
    }

    /**
     * @param  array<string, int|float>  $columns
     * @param  array<string, mixed>  $extra
     */
    public function incrementEach(array $columns, array $extra = []): int
    {
        $this->assertNoTenantMutation($columns);
        $this->assertNoTenantMutation($extra);

        return parent::incrementEach($columns, $extra);
    }

    /**
     * @param  array<string, int|float>  $columns
     * @param  array<string, mixed>  $extra
     */
    public function decrementEach(array $columns, array $extra = []): int
    {
        $this->assertNoTenantMutation($columns);
        $this->assertNoTenantMutation($extra);

        return parent::decrementEach($columns, $extra);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return int<0, max>
     */
    public function updateFrom(array $values): int
    {
        $this->assertNoTenantMutation($values);

        return $this->toBase()->updateFrom($values);
    }

    public function truncate(): never
    {
        throw new LogicException('Truncating a tenant-owned table is not allowed through the tenant model.');
    }

    public function insertUsing(array $columns, $query): never
    {
        throw new LogicException('Set-based inserts must provide tenant_id explicitly through a reviewed data path.');
    }

    public function insertOrIgnoreUsing(array $columns, $query): never
    {
        throw new LogicException('Set-based inserts must provide tenant_id explicitly through a reviewed data path.');
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<int, array<string, mixed>>
     */
    private function tenantRows(array $values): array
    {
        if ($values === []) {
            return [];
        }

        $rows = array_is_list($values) && isset($values[0]) && is_array($values[0])
            ? $values
            : [$values];
        $tenantId = $this->tenantId();

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                throw new InvalidArgumentException('Tenant-owned inserts must contain associative rows.');
            }

            $this->assertTenantValue($row);
            $row['tenant_id'] = $tenantId;
            $rows[$index] = $row;
        }

        return $rows;
    }

    /** @param array<string, mixed> $values */
    private function assertTenantValue(array $values): void
    {
        if (! array_key_exists('tenant_id', $values)) {
            return;
        }

        if (filter_var($values['tenant_id'], FILTER_VALIDATE_INT) !== $this->tenantId()) {
            throw new LogicException('A tenant-owned write cannot set a different tenant_id.');
        }
    }

    /** @param array<string, mixed> $values */
    private function assertNoTenantMutation(array $values): void
    {
        foreach (array_keys($values) as $column) {
            $this->assertNotTenantColumn((string) $column);
        }
    }

    /** @param array<int, string> $columns */
    private function assertNoTenantColumnInList(array $columns): void
    {
        foreach ($columns as $column) {
            $this->assertNotTenantColumn($column);
        }
    }

    /** @param array<int, string> $columns */
    private function containsTenantColumn(array $columns): bool
    {
        foreach ($columns as $column) {
            if ($this->isTenantColumn($column)) {
                return true;
            }
        }

        return false;
    }

    private function assertNotTenantColumn(string $column): void
    {
        if ($this->isTenantColumn($column)) {
            throw new LogicException('The tenant_id of an existing record cannot be changed by a bulk write.');
        }
    }

    private function isTenantColumn(string $column): bool
    {
        $normalizedColumn = strtolower(str_replace(['"', '`', '[', ']'], '', $column));

        return $normalizedColumn === 'tenant_id' || str_ends_with($normalizedColumn, '.tenant_id');
    }

    private function tenantId(): int
    {
        return app(TenantContext::class)->requireTenantId();
    }
}
