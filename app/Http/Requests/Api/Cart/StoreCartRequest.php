<?php
namespace App\Http\Requests\Api\Cart;
use Illuminate\Foundation\Http\FormRequest;
class StoreCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'waiter_id'      => 'nullable|exists:waiters,id',
            'customer_id'    => 'nullable|exists:customers,id',
            'customer_name'  => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'discount_type'  => 'nullable|in:percent,flat',
            'discount_value' => 'nullable|numeric|min:0',
            'tax_percent'    => 'nullable|numeric|min:0|max:100',
            'notes'          => 'nullable|string',
        ];
    }
}