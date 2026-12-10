<?php

namespace App\Http\Requests\Api\Purchase;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('purchase_date')) {
            $this->merge([
                'purchase_date' => now()->toDateString(),
            ]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'purchase_date' => ['required', 'date_format:Y-m-d'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array'],
            'items.*.material_id' => ['required', 'integer', Rule::exists('tenant.materials', 'id')],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999999.999'],
            'items.*.purchase_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'items.*.purchase_rate' => ['prohibited'],
            'items.*.amount' => ['prohibited'],
            'items.*.rate' => ['prohibited'],
        ];
    }
}
