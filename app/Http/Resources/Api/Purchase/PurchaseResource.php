<?php

namespace App\Http\Resources\Api\Purchase;

use App\Models\MaterialTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseResource extends JsonResource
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
            'purchase_id' => $this->purchase_id,
            'purchase_date' => $this->purchase_date->format('Y-m-d'),
            'items' => PurchaseItemResource::collection($this->whenLoaded('items')),
            'total_amount' => $this->whenLoaded('items', fn (): float => $this->totalAmount()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function totalAmount(): float
    {
        $amount = (float) MaterialTransaction::query()
            ->where('purchase_id', $this->id)
            ->where('transaction_type', MaterialTransaction::TYPE_STOCK_IN)
            ->sum('amount');

        if ($amount === 0.0) {
            $amount = (float) $this->items->sum(
                fn ($item): float => (float) $item->quantity * (float) $item->purchase_rate,
            );
        }

        return round($amount, 2);
    }
}
