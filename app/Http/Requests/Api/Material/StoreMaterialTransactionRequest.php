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
            'quantity' => ['required', 'numeric', 'gt:0'],
            'amount' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'transaction_date' => ['sometimes', 'date_format:Y-m-d'],
            'note' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
