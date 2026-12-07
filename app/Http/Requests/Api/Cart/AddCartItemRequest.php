<?php
namespace App\Http\Requests\Api\Cart;
use Illuminate\Foundation\Http\FormRequest;
class AddCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'menu_id'     => 'required|exists:menus,id',
            'variant_id'  => 'nullable|exists:menu_variants,id',
            'quantity'    => 'nullable|integer|min:1',
            'addon_ids'   => 'nullable|array',
            'addon_ids.*' => 'integer|exists:menu_addons,id',
            'notes'       => 'nullable|string',
        ];
    }
}