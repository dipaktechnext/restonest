<?php

namespace App\Services\Api\MenuItem;

use App\Models\MenuItem;
use App\Models\MenuVariant;
use Illuminate\Database\Eloquent\Collection;

class MenuVariantService
{
    /**
     * @return Collection<int, MenuVariant>|null
     */
    public function list(string $menuItemId): ?Collection
    {
        $menuItem = MenuItem::query()->find($menuItemId);

        if (! $menuItem) {
            return null;
        }

        return $menuItem->variants()->orderBy('id')->get();
    }

    public function find(string $menuItemId, string $variantId): ?MenuVariant
    {
        $menuItem = MenuItem::query()->find($menuItemId);

        if (! $menuItem) {
            return null;
        }

        return $menuItem->variants()->find($variantId);
    }

    /**
     * @param  array{name: string, price: numeric-string|int|float, is_active?: bool|int|string}  $attributes
     */
    public function create(string $menuItemId, array $attributes): ?MenuVariant
    {
        $menuItem = MenuItem::query()->find($menuItemId);

        if (! $menuItem) {
            return null;
        }

        return $menuItem->variants()->create($attributes)->refresh();
    }

    /**
     * @param  array{name?: string, price?: numeric-string|int|float, is_active?: bool|int|string}  $attributes
     */
    public function update(string $menuItemId, string $variantId, array $attributes): ?MenuVariant
    {
        $variant = $this->find($menuItemId, $variantId);

        if (! $variant) {
            return null;
        }

        $variant->fill($attributes);
        $variant->save();

        return $variant->refresh();
    }

    public function delete(string $menuItemId, string $variantId): bool
    {
        $variant = $this->find($menuItemId, $variantId);

        if (! $variant) {
            return false;
        }

        $variant->delete();

        return true;
    }
}
