<?php

namespace App\Services\Api\Table;

use App\Models\RestaurantTable;
use Illuminate\Database\Eloquent\Collection;

class RestaurantTableService
{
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
