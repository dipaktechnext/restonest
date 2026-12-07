<?php

namespace App\Http\Resources\Api\MenuItem;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuItemResource extends JsonResource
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
            'category_id' => $this->category_id,
            'name' => $this->name,
            'image' => $this->image,
            'food_type' => strtolower($this->type),
            'price' => $this->price,
            'is_available' => $this->is_available,
            'variants' => MenuVariantResource::collection($this->whenLoaded('variants')),
            'addons' => MenuAddonResource::collection($this->whenLoaded('addons')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
