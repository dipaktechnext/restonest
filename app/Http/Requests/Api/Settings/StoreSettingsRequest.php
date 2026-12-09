<?php

namespace App\Http\Requests\Api\Settings;

use App\Models\Settings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSettingsRequest extends FormRequest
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
        $settings = Settings::query()->first();

        return [
            'business_name' => ['required', 'string', 'max:255'],
            'business_email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('settings', 'business_email')
                    ->ignore($settings?->id),
            ],
            'business_phone' => ['nullable', 'string', 'max:20'],
            'business_address' => ['nullable', 'string'],
            'business_logo' => ['nullable'],
            'business_gst' => ['nullable', 'string'],
            'business_hsn_code' => ['nullable', 'string'],
            'show_business_name' => ['nullable', 'boolean'],
            'show_business_email' => ['nullable', 'boolean'],
            'show_business_phone' => ['nullable', 'boolean'],
            'show_business_address' => ['nullable', 'boolean'],
            'show_business_logo' => ['nullable', 'boolean'],
            'show_business_gst' => ['nullable', 'boolean'],
            'show_business_hsn_code' => ['nullable', 'boolean'],
            'clp_minimum_spend' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'clp_reward_per_points_value' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0'],
            'clp_points_per_minimum_spend' => ['nullable', 'integer', 'min:1'],
            'api_token' => ['nullable', 'string', 'max:255'],
            'bearer_token' => ['nullable', 'string', 'max:255'],
        ];
    }
}
