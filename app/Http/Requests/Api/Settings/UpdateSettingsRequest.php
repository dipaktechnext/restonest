<?php

namespace App\Http\Requests\Api\Settings;

use App\Models\Settings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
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
            'business_name' => ['sometimes', 'required', 'string', 'max:255'],
            'business_email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique(Settings::class, 'business_email')->ignore($this->route('settings'))],
            'business_phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'business_address' => ['sometimes', 'nullable', 'string'],
            'business_logo' => ['sometimes', 'nullable', 'string'],
            'business_gst' => ['sometimes', 'nullable', 'string'],
            'business_hsn_code' => ['sometimes', 'nullable', 'string'],
            'show_business_name' => ['sometimes', 'nullable', 'boolean'],
            'show_business_email' => ['sometimes', 'nullable', 'boolean'],
            'show_business_phone' => ['sometimes', 'nullable', 'boolean'],
            'show_business_address' => ['sometimes', 'nullable', 'boolean'],
            'show_business_logo' => ['sometimes', 'nullable', 'boolean'],
            'show_business_gst' => ['sometimes', 'nullable', 'boolean'],
            'show_business_hsn_code' => ['sometimes', 'nullable', 'boolean'],
            'clp_minimum_spend' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'clp_reward_per_points_value' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'gt:0'],
            'clp_points_per_minimum_spend' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'api_token' => ['sometimes', 'nullable', 'string'],
            'bearer_token' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
