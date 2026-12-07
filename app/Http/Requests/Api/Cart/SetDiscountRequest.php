<?php
namespace App\Http\Requests\Api\Cart;
use Illuminate\Foundation\Http\FormRequest;

class SetDiscountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'discount_type'  => 'required|in:percent,flat',
            'discount_value' => 'required|numeric|min:0',
        ];
    }
}