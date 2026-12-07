<?php

namespace App\Services\Api\MenuItem;

use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MenuItemService
{
    private const RELATIONS = ['variants', 'addons'];

    /**
     * @return Collection<int, MenuItem>
     */
  public function list(?int $categoryId = null, ?string $type = null): Collection
{
    return MenuItem::query()
        ->with(self::RELATIONS)
        ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
        ->when($type, function ($q) use ($type) {
            if ($type !== 'BOTH') {
                $q->where('type', $type);
            }
        })
        ->orderBy('id')
        ->get();
}

    public function find(string $menuItemId): ?MenuItem
    {
        return MenuItem::query()->with(self::RELATIONS)->find($menuItemId);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): MenuItem
    {
        $variants = $attributes['variants'] ?? [];
        $addons = $attributes['addons'] ?? [];
        unset($attributes['variants'], $attributes['addons']);

        $attributes = $this->normalizeAttributes($attributes);

        if (($attributes['image'] ?? null) instanceof UploadedFile) {
            $attributes['image'] = $this->storeImage($attributes['image']);
        }

        return DB::connection('tenant')->transaction(function () use ($attributes, $variants, $addons): MenuItem {
            $menuItem = MenuItem::query()->create($attributes);

            if ($variants !== []) {
                $menuItem->variants()->createMany($variants);
            }

            if ($addons !== []) {
                $menuItem->addons()->createMany($addons);
            }

            return $menuItem->load(self::RELATIONS);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(string $menuItemId, array $attributes): ?MenuItem
    {
        $menuItem = MenuItem::query()->find($menuItemId);

        if (! $menuItem) {
            return null;
        }

        $hasVariants = array_key_exists('variants', $attributes);
        $variants = $attributes['variants'] ?? [];
        $hasAddons = array_key_exists('addons', $attributes);
        $addons = $attributes['addons'] ?? [];
        unset($attributes['variants'], $attributes['addons']);

        $attributes = $this->normalizeAttributes($attributes);

        if (($attributes['image'] ?? null) instanceof UploadedFile) {
            $attributes['image'] = $this->storeImage($attributes['image']);
        }

        return DB::connection('tenant')->transaction(function () use (
            $menuItem,
            $attributes,
            $hasVariants,
            $variants,
            $hasAddons,
            $addons,
        ): MenuItem {
            $menuItem->fill($attributes);
            $menuItem->save();

            if ($hasVariants) {
                $menuItem->variants()->delete();
                $menuItem->variants()->createMany($variants);
            }

            if ($hasAddons) {
                $menuItem->addons()->delete();
                $menuItem->addons()->createMany($addons);
            }

            return $menuItem->refresh()->load(self::RELATIONS);
        });
    }

    public function delete(string $menuItemId): bool
    {
        $menuItem = MenuItem::query()->find($menuItemId);

        if (! $menuItem) {
            return false;
        }

        $menuItem->delete();

        return true;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalizeAttributes(array $attributes): array
    {
        $uploadedImage = $attributes['image'] ?? null;

        if (array_key_exists('image_url', $attributes)) {
            $attributes['image'] = $attributes['image_url'];
            unset($attributes['image_url']);
        }

        if ($uploadedImage instanceof UploadedFile) {
            $attributes['image'] = $uploadedImage;
        }

        if (isset($attributes['food_type'])) {
            $attributes['type'] = strtoupper($attributes['food_type']);
            unset($attributes['food_type']);
        }

        return $attributes;
    }

    private function storeImage(UploadedFile $image): string
    {
        $path = $image->store('menu-item', 'public');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Unable to store menu item image.');
        }

        return $path;
    }
}
