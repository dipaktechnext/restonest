<?php

namespace App\Services\Api\Table;

use App\Models\RestaurantTable;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class RestaurantTableService
{
    public function __construct(private SubscriptionService $subscriptions) {}

    /**
     * @return Collection<int, RestaurantTable>
     */
    public function list(): Collection
    {
        return RestaurantTable::query()->orderBy('id')->get();
    }

    public function find(string $tableId): ?RestaurantTable
    {
        return RestaurantTable::query()->find($tableId);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): RestaurantTable
    {
        $tenantId = tenant()?->getTenantKey();
        $tableNumber = (string) ($attributes['table_number'] ?? '');
        if ($this->isDiningTable($tableNumber) && $tenantId) {
            $currentTables = RestaurantTable::query()->where('table_number', '!=', '0')->count();

            if (! $this->subscriptions->tenantAllowsFeatureUsage(
                (string) $tenantId,
                'tables.multiple',
                $currentTables,
                1,
                1,
            )) {
                throw ValidationException::withMessages([
                    'table_number' => 'The active subscription table limit has been reached.',
                ]);
            }
        }

        $table = RestaurantTable::query()->create($attributes);

        return $table->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(string $tableId, array $attributes): ?RestaurantTable
    {
        $table = $this->find($tableId);

        if (! $table) {
            return null;
        }

        $tenantId = tenant()?->getTenantKey();
        $newTableNumber = (string) ($attributes['table_number'] ?? $table->table_number);
        if (
            $tenantId
            && ! $this->isDiningTable((string) $table->table_number)
            && $this->isDiningTable($newTableNumber)
        ) {
            $currentTables = RestaurantTable::query()->where('table_number', '!=', '0')->count();

            if (! $this->subscriptions->tenantAllowsFeatureUsage(
                (string) $tenantId,
                'tables.multiple',
                $currentTables,
                1,
                1,
            )) {
                throw ValidationException::withMessages([
                    'table_number' => 'The active subscription table limit has been reached.',
                ]);
            }
        }

        $table->fill($attributes);
        $table->save();

        return $table->refresh();
    }

    public function delete(string $tableId): bool
    {
        $table = $this->find($tableId);

        if (! $table) {
            return false;
        }

        return (bool) $table->delete();
    }

    private function isDiningTable(string $tableNumber): bool
    {
        return $tableNumber !== '' && $tableNumber !== '0';
    }
}
