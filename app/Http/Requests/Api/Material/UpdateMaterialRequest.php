<?php

namespace App\Http\Requests\Api\Material;

use App\Models\Material;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaterialRequest extends FormRequest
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
            'item_name' => ['sometimes', 'required', 'string', 'max:255'],
            'unit_type' => ['sometimes', 'required', Rule::in(Material::UNIT_TYPES)],
            'initial_stock' => ['sometimes', 'numeric', 'min:0'],
        ];
    }
}
