<?php

namespace App\Http\Resources\Api\CustomerReward;

use App\Models\CustomerReward;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerRewardRedemptionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array{reward: CustomerReward, balance: string, discount_amount: string, replayed: bool, noop?: bool} $result */
        $result = $this->resource;
        $reward = $result['reward'];

        $data = [
            'id' => $reward->id,
            'customer_id' => $reward->customer_id,
            'points_redeemed' => $reward->points,
            'entry_type' => $reward->entry_type,
            'reference' => $reward->reference,
            'discount_amount' => $result['discount_amount'],
            'balance' => $result['balance'],
            'replayed' => $result['replayed'],
        ];

        if ($result['noop'] ?? false) {
            $data['noop'] = true;
        }

        return $data;
    }
}
