<?php
namespace App\Http\Requests\Api\Cart;
use Illuminate\Foundation\Http\FormRequest;
class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantity'    => 'sometimes|integer|min:1',
            'addon_ids'   => 'nullable|array',
            'addon_ids.*' => 'integer|exists:menu_addons,id',
            'notes'       => 'nullable|string',
        ];
    }
}