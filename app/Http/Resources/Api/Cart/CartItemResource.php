<?php
namespace App\Http\Resources\Api\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'menu_id'      => $this->menu_id,
            'variant_id'   => $this->variant_id,
            'menu_name'    => $this->menu_name,
            'variant_name' => $this->variant_name,
            'base_price'   => (float) $this->base_price,
            'unit_price'   => (float) $this->unit_price,
            'quantity'     => (int) $this->quantity,
            'line_total'   => (float) $this->line_total,
            'addons_total' => (float) $this->addons_total,
            'notes'        => $this->notes,
            'menu'         => $this->whenLoaded('menu', fn () => [
                'id'    => $this->menu->id,
                'name'  => $this->menu->name,
                'image' => $this->menu->image,
            ]),
            'addons'       => $this->whenLoaded('addons', fn () => $this->addons->map(fn ($a) => [
                'id'         => $a->id,
                'addon_id'   => $a->addon_id,
                'addon_name' => $a->addon_name,
                'price'      => (float) $a->price,
            ])),
        ];
    }
}