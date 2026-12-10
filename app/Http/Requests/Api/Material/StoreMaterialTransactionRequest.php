<?php

namespace App\Http\Requests\Api\Material;

use App\Models\MaterialTransaction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaterialTransactionRequest extends FormRequest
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
            'transaction_type' => ['required', Rule::in(MaterialTransaction::TYPES)],
            'transaction_mode' => ['sometimes', Rule::in(MaterialTransaction::MODES)],
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999999.999'],
            'purchase_amount' => [
                'required_if:transaction_type,stock in',
                'prohibited_unless:transaction_type,stock in',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99',
            ],
            'amount' => ['prohibited'],
            'rate' => ['prohibited'],
            'purchase_rate' => ['prohibited'],
            'transaction_date' => ['sometimes', 'date_format:Y-m-d'],
            'note' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
