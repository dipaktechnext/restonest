<?php

namespace App\Http\Requests\Api\MenuItem;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMenuItemRequest extends FormRequest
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
            'category_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('tenant.categories', 'id')->whereNull('deleted_at'),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'image' => ['sometimes', 'nullable', 'image', 'max:5120'],
            'image_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'food_type' => ['sometimes', 'string', Rule::in(['veg', 'nonveg', 'VEG', 'NONVEG'])],
            'price' => ['sometimes', 'numeric', 'min:0', 'max:99999999.99'],
            'is_available' => ['sometimes', 'boolean'],
            'variants' => ['sometimes', 'array'],
            'variants.*' => ['required', 'array:name,price,is_active'],
            'variants.*.name' => ['required', 'string', 'max:255'],
            'variants.*.price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'variants.*.is_active' => ['sometimes', 'boolean'],
            'addons' => ['sometimes', 'array'],
            'addons.*' => ['required', 'array:name,price,is_active'],
            'addons.*.name' => ['required', 'string', 'max:255'],
            'addons.*.price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'addons.*.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
