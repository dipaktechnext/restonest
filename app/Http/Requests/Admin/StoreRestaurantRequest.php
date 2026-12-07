<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRestaurantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_master_admin ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_password' => ['required', 'string', 'min:12', 'confirmed'],
            'plan_price_id' => [
                'required',
                'integer',
                Rule::exists('subscription_plan_prices', 'id')
                    ->where(fn ($query) => $query
                        ->where('is_active', true)
                        ->whereIn('billing_cycle', ['monthly', 'yearly'])),
            ],
        ];
    }
}
