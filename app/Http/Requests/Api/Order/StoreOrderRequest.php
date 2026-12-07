<?php
namespace App\Http\Requests\Api\Order;
use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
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
            'cart_id' => ['required', 'exists:carts,id'],
            'InvoiceNumber' => ['required', 'string', 'max:255'],
            'invoice_year' => ['required', 'integer'],
            'payments'         => ['required', 'array'],
            'payments.*'       => ['required', 'numeric'],
        ];
    }
}
