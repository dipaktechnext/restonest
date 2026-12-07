<?php

namespace App\Services\Api\MenuItem;

use App\Models\MenuAddon;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Collection;

class MenuAddonService
{
    /**
     * @return Collection<int, MenuAddon>|null
     */
    public function list(string $menuItemId): ?Collection
    {
        $menuItem = MenuItem::query()->find($menuItemId);

        if (! $menuItem) {
            return null;
        }

        return $menuItem->addons()->orderBy('id')->get();
    }

    public function find(string $menuItemId, string $addonId): ?MenuAddon
    {
        $menuItem = MenuItem::query()->find($menuItemId);

        if (! $menuItem) {
            return null;
        }

        return $menuItem->addons()->find($addonId);
    }

    /**
     * @param  array{name: string, price: numeric-string|int|float, is_active?: bool|int|string}  $attributes
     */
    public function create(string $menuItemId, array $attributes): ?MenuAddon
    {
        $menuItem = MenuItem::query()->find($menuItemId);

        if (! $menuItem) {
            return null;
        }

        return $menuItem->addons()->create($attributes)->refresh();
    }

    /**
     * @param  array{name?: string, price?: numeric-string|int|float, is_active?: bool|int|string}  $attributes
     */
    public function update(string $menuItemId, string $addonId, array $attributes): ?MenuAddon
    {
        $addon = $this->find($menuItemId, $addonId);

        if (! $addon) {
            return null;
        }

        $addon->fill($attributes);
        $addon->save();

        return $addon->refresh();
    }

    public function delete(string $menuItemId, string $addonId): bool
    {
        $addon = $this->find($menuItemId, $addonId);

        if (! $addon) {
            return false;
        }

        $addon->delete();

        return true;
    }
}
