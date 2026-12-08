<?php

namespace App\Services\Api\Material;

use App\Models\Material;
use App\Models\MaterialTransaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class MaterialService
{
    /**
     * @return Collection<int, Material>
     */
    public function list(?string $search = null): Collection
    {
        $query = $this->withStockTotals()->orderBy('id');

        if ($search !== null && $search !== '') {
            $query->where('item_name', 'like', '%'.$search.'%');
        }

        return $query->get();
    }

    public function find(string $materialId): ?Material
    {
        return $this->withStockTotals()->find($materialId);
    }

    /**
     * @param  array{item_name: string, unit_type: string, initial_stock?: int|float|string}  $attributes
     */
    public function create(array $attributes): Material
    {
        $material = Material::query()->create($attributes);

        return $this->withStockTotals()->findOrFail($material->getKey());
    }

    /**
     * @param  array{item_name?: string, unit_type?: string, initial_stock?: int|float|string}  $attributes
     */
    public function update(string $materialId, array $attributes): ?Material
    {
        $material = Material::query()->find($materialId);

        if (! $material) {
            return null;
        }

        $material->fill($attributes);
        $material->save();

        return $this->find($materialId);
    }

    public function delete(string $materialId): bool
    {
        $material = Material::query()->find($materialId);

        if (! $material) {
            return false;
        }

        $material->delete();

        return true;
    }

    /**
     * @return Builder<Material>
     */
    private function withStockTotals(): Builder
    {
        return Material::query()
            ->withSum([
                'transactions as stock_in_total' => static fn (Builder $query): Builder => $query
                    ->where('transaction_type', MaterialTransaction::TYPE_STOCK_IN),
            ], 'quantity')
            ->withSum([
                'transactions as stock_out_total' => static fn (Builder $query): Builder => $query
                    ->where('transaction_type', MaterialTransaction::TYPE_STOCK_OUT),
            ], 'quantity')
            ->withSum([
                'transactions as return_total' => static fn (Builder $query): Builder => $query
                    ->where('transaction_type', MaterialTransaction::TYPE_RETURN),
            ], 'quantity');
    }
}
