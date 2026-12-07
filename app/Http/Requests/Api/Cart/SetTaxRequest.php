<?php
namespace App\Http\Requests\Api\Cart;
use Illuminate\Foundation\Http\FormRequest;

class SetTaxRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tax_percent' => 'required|numeric|min:0|max:100',
        ];
    }
}