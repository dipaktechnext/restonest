<?php

namespace App\Services\Api\Table;

use App\Models\Reservation;
use Illuminate\Database\Eloquent\Collection;

class TableReservationService
{
    /**
     * @return Collection<int, Reservation>
     */
    public function list(): Collection
    {
        return Reservation::query()
            ->orderBy('reservation_date')
            ->orderBy('reservation_from_time')
            ->orderBy('id')
            ->get();
    }

    public function find(string $reservationId): ?Reservation
    {
        return Reservation::query()->find($reservationId);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Reservation
    {
        return Reservation::query()->create($attributes)->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(string $reservationId, array $attributes): ?Reservation
    {
        $reservation = $this->find($reservationId);

        if (! $reservation) {
            return null;
        }

        $reservation->fill($attributes);
        $reservation->save();

        return $reservation->refresh();
    }

    public function delete(string $reservationId): bool
    {
        $reservation = $this->find($reservationId);

        if (! $reservation) {
            return false;
        }

        return (bool) $reservation->delete();
    }
}
