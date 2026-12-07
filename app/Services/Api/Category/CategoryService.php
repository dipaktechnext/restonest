<?php

namespace App\Services\Api\Category;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class CategoryService
{
    /**
     * @return Collection<int, Category>
     */
   public function list(?string $type = null): Collection
{
    $query = Category::query()->orderBy('id');

    if ($type == 'BOTH') {
        $query->whereIn('type', ['VEG', 'NONVEG', 'BOTH']);
    } elseif ($type !== null) {
        $query->where('type', $type);
    }

    return $query->get();
}

    public function find(string $categoryId): ?Category
    {
        return Category::query()->find($categoryId);
    }

    /**
     * @param  array{name: string, type?: string|null, image?: UploadedFile|null, is_active?: bool|int|string}  $attributes
     */
    public function create(array $attributes): Category
    {
        if (($attributes['image'] ?? null) instanceof UploadedFile) {
            $attributes['image'] = $this->storeImage($attributes['image']);
        }

        $category = Category::query()->create($attributes);

        return $category->refresh();
    }

    /**
     * @param  array{name?: string, type?: string|null, image?: UploadedFile|null, is_active?: bool|int|string}  $attributes
     */
    public function update(string $categoryId, array $attributes): ?Category
    {
        $category = $this->find($categoryId);

        if (! $category) {
            return null;
        }

        if (($attributes['image'] ?? null) instanceof UploadedFile) {
            $attributes['image'] = $this->storeImage($attributes['image']);
        }

        $category->fill($attributes);
        $category->save();

        return $category->refresh();
    }

    public function delete(string $categoryId): bool
    {
        $category = $this->find($categoryId);

        if (! $category) {
            return false;
        }

        $category->delete();

        return true;
    }

    private function storeImage(UploadedFile $image): string
    {
        $path = $image->store('category', 'public');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Unable to store category image.');
        }

        return $path;
    }
}
