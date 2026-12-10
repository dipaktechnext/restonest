<?php

namespace App\Services\Api\Material;

use App\Models\Material;
use App\Models\MaterialTransaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use RuntimeException;

class MaterialService
{
    private const PER_PAGE = 20;

    /**
     * @return array<int, array{item_name: string, unit_type: string}>
     */
    public function masterList(): array
    {
        $path = database_path('seeders/data/kitchen_items_master.json');

        if (! is_file($path)) {
            throw new RuntimeException('The kitchen materials master list is missing.');
        }

        $contents = file_get_contents($path);

        if (! is_string($contents)) {
            throw new RuntimeException('The kitchen materials master list could not be read.');
        }

        $materials = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($materials) || ! array_is_list($materials)) {
            throw new RuntimeException('The kitchen materials master list has an invalid format.');
        }

        return $materials;
    }

    /**
     * @return LengthAwarePaginator<int, array{item_name: string, unit_type: string}>
     */
    public function paginatedMasterList(): LengthAwarePaginator
    {
        $materials = $this->masterList();
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = self::PER_PAGE;

        return (new LengthAwarePaginator(
            array_slice($materials, ($currentPage - 1) * $perPage, $perPage),
            count($materials),
            $perPage,
            $currentPage,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        ))->withQueryString();
    }

    /**
     * @return LengthAwarePaginator<int, Material>
     */
    public function list(?string $search = null): LengthAwarePaginator
    {
        $query = $this->withStockTotals()->orderBy('id');

        if ($search !== null && $search !== '') {
            $query->where('item_name', 'like', '%'.$search.'%');
        }

        return $query->paginate(self::PER_PAGE)->withQueryString();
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
