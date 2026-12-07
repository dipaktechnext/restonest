<?php

namespace App\Http\Requests\Api\CustomerReward;

use App\Models\Customer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RedeemCustomerRewardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists(Customer::class, 'id')->whereNull('deleted_at'),
            ],
            'points_to_redeem' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'order_amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'reference' => ['required', 'string', 'max:255'],
        ];
    }
}
