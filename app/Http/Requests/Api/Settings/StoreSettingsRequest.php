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
            'clp_minimum_spend' => ['nullable', 'numeric', 'decimal:0,2'],
            'clp_reward_per_points_value' => ['nullable', 'numeric'],
            'clp_points_per_minimum_spend' => ['nullable', 'integer'],
            'api_token' => ['nullable', 'string', 'max:255'],
            'bearer_token' => ['nullable', 'string', 'max:255'],
            'metrial_manage_type' => ['nullable', Rule::in(['manual'])],
            'ebill_sent_whatsapp' => ['nullable', 'boolean'],
            'whatsapp_connect_access' => ['nullable', Rule::in(['anyone', 'only_me'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'metrial_manage_type.in' => 'This service is under process',
        ];
    }
}
