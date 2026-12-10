<?php

namespace App\Http\Resources\Api\Material;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaterialTransactionResource extends JsonResource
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
            'material_id' => $this->material_id,
            'purchase_id' => $this->purchase_id,
            'transaction_type' => $this->transaction_type,
            'transaction_mode' => $this->transaction_mode,
            'item_name' => $this->item_name,
            'unit_type' => $this->unit_type,
            'quantity' => (float) $this->quantity,
            'amount' => (float) $this->amount,
            'rate' => $this->rate === null ? null : (float) $this->rate,
            'transaction_date' => $this->transaction_date->format('Y-m-d'),
            'note' => $this->note,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
