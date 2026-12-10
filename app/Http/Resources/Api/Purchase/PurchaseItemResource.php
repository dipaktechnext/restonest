<?php

namespace App\Http\Resources\Api\Purchase;

use App\Models\MaterialTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $quantity = (float) $this->quantity;
        $transactions = MaterialTransaction::query()
            ->where('purchase_id', $this->purchase_id)
            ->where('material_id', $this->material_id)
            ->where('transaction_type', MaterialTransaction::TYPE_STOCK_IN)
            ->get(['quantity', 'amount']);
        $transactionQuantity = (float) $transactions->sum('quantity');
        $transactionAmount = (float) $transactions->sum('amount');
        $purchaseRate = $transactionQuantity > 0
            ? $transactionAmount / $transactionQuantity
            : (float) $this->purchase_rate;
        $purchaseAmount = $transactionQuantity > 0
            ? round($quantity * $purchaseRate, 2)
            : round($quantity * (float) $this->purchase_rate, 2);

        return [
            'id' => $this->id,
            'purchase_id' => $this->purchase_id,
            'material_id' => $this->material_id,
            'material' => $this->whenLoaded('material', fn (): array => [
                'id' => $this->material->id,
                'item_name' => $this->material->item_name,
                'unit_type' => $this->material->unit_type,
            ]),
            'quantity' => $quantity,
            'purchase_rate' => round($purchaseRate, 10),
            'purchase_amount' => $purchaseAmount,
            'line_amount' => $purchaseAmount,
        ];
    }
}
