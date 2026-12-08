<?php

namespace App\Http\Resources\Api\Material;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaterialResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $stockIn = (float) ($this->stock_in_total ?? 0);
        $stockOut = (float) ($this->stock_out_total ?? 0);
        $returns = (float) ($this->return_total ?? 0);
        $currentStock = round((float) $this->initial_stock + $stockIn + $returns - $stockOut, 3);

        return [
            'id' => $this->id,
            'item_name' => $this->item_name,
            'unit_type' => $this->unit_type,
            'initial_stock' => (float) $this->initial_stock,
            'current_stock' => $currentStock,
            'status' => $currentStock > 0 ? 'in_stock' : 'low_stock',
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
