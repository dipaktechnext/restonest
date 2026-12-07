<?php

namespace App\Http\Resources\Api\CustomerReward;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerRewardBalanceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array{customer: Customer, discount_amount: string, noop?: bool} $result */
        $result = $this->resource;
        $customer = $result['customer'];

        $data = [
            'customer_id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'points' => $customer->points,
            'discount_amount' => $result['discount_amount'],
        ];

        if ($result['noop'] ?? false) {
            $data['noop'] = true;
        }

        return $data;
    }
}
