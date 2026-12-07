<?php

namespace App\Http\Requests\Api\Table;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRestaurantTableRequest extends FormRequest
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
            'table_number' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('tenant.tables', 'table_number')->ignore($this->route('table')),
            ],
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seating_capacity' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
