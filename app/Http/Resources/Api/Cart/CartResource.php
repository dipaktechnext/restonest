<?php
namespace App\Http\Resources\Api\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'table_id'        => $this->table_id,
            'order_type'      => $this->order_type,
            'status'          => $this->status,
            'waiter_name'     => $this->waiter_name,
            'table'           => $this->whenLoaded('table', fn () => [
                'id'           => $this->table->id,
                'table_number' => $this->table->table_number,
                'name'         => $this->table->name,
                'status'       => $this->table->status,
            ]),
            'waiter'          => $this->whenLoaded('waiter', fn () => [
                'id'    => $this->waiter->id,
                'name'  => $this->waiter->name,
                'phone' => $this->waiter->phone,
            ]),
            'customer'        => $this->whenLoaded('customer', fn () => $this->customer ? [
                'id'    => $this->customer->id,
                'name'  => $this->customer->name,
                'phone' => $this->customer->phone,
            ] : null),
            'discount_type'   => $this->discount_type,
            'discount_value'  => (float) $this->discount_value,
            'discount_amount' => (float) $this->discount_amount,
            'tax_percent'     => (float) $this->tax_percent,
            'tax_amount'      => (float) $this->tax_amount,
            'subtotal'        => (float) $this->subtotal,
            'total'           => (float) $this->total,
            'notes'           => $this->notes,
            'items_count'     => $this->whenLoaded('items', fn () => $this->items->count()),
            'items'           => CartItemResource::collection($this->whenLoaded('items')),
        ];
    }
}