<?php

namespace App\Services\Api\Waiter;

use App\Models\Waiter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class WaiterService
{
    /**
     * Paginated list with optional filters.
     *
     * @param  array{search?:?string,status?:?string,only_trashed?:bool}  $filters
     */
    public function list(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Waiter::query()
            ->when(! empty($filters['only_trashed']), fn ($q) => $q->onlyTrashed())
            ->search($filters['search'] ?? null) // requires scopeSearch() on model
            ->when(
                ! empty($filters['status']),
                fn ($q) => $q->where('status', $filters['status'])
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(string $id): ?Waiter
    {
        return Waiter::find($id);
    }

    public function create(array $data): Waiter
    {
        $data['status'] = $data['status'] ?? Waiter::STATUS_ACTIVE;

        return Waiter::create($data);
    }

    public function update(string $id, array $data): ?Waiter
    {
        $waiter = Waiter::find($id);

        if (! $waiter) {
            return null;
        }

        $waiter->fill($data);
        $waiter->save();

        return $waiter->refresh();
    }

    public function delete(string $id): bool
    {
        $waiter = Waiter::find($id);

        if (! $waiter) {
            return false;
        }

        return (bool) $waiter->delete();
    }

    public function restore(int $id): ?Waiter
    {
        $waiter = Waiter::withTrashed()->find($id);

        if (! $waiter) {
            return null;
        }

        if ($waiter->trashed()) {
            $waiter->restore();
        }

        return $waiter->refresh();
    }

    public function forceDelete(int $id): bool
    {
        $waiter = Waiter::withTrashed()->find($id);

        if (! $waiter) {
            return false;
        }

        return (bool) $waiter->forceDelete();
    }

    public function toggleStatus(string $id): ?Waiter
    {
        $waiter = Waiter::find($id);

        if (! $waiter) {
            return null;
        }

        $waiter->isActive()
            ? $waiter->markInactive()
            : $waiter->markActive();

        return $waiter->refresh();
    }

    /**
     * @param  int[]  $ids
     */
    public function bulkStatus(array $ids, string $status): Collection
    {
        Waiter::whereIn('id', $ids)->update(['status' => $status]);

        return Waiter::whereIn('id', $ids)->get();
    }
}
