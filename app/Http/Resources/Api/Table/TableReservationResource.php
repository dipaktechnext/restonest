<?php

namespace App\Http\Resources\Api\Table;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TableReservationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'table_id' => $this->table_id,
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'customer_notes' => $this->customer_notes,
            'reservation_date' => $this->reservation_date?->toDateString(),
            'reservation_from_time' => $this->reservation_from_time,
            'reservation_to_time' => $this->reservation_to_time,
            'number_of_guests' => $this->number_of_guests,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
