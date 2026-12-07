<?php

namespace App\Http\Requests\Api\Waiter;

use App\Models\Waiter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWaiterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // ---- Required ----
            'name' => [
                'required',
                'string',
                'min:2',
                'max:255',
            ],

            'phone' => [
                'required',
                'string',
                'regex:/^[0-9+\-\s]{7,20}$/',
                Rule::unique('waiters', 'phone')->whereNull('deleted_at'),
            ],

            // ---- Optional ----
            'email' => [
                'nullable',
                'email:rfc,dns',
                'max:255',
                Rule::unique('waiters', 'email')->whereNull('deleted_at'),
            ],

            'status' => [
                'sometimes',
                Rule::in(Waiter::statuses()),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Waiter name is required.',
            'name.min'       => 'Waiter name must be at least 2 characters.',
            'phone.required' => 'Phone number is required.',
            'phone.regex'    => 'Phone number format is invalid.',
            'phone.unique'   => 'This phone number is already registered.',
            'email.email'    => 'Please enter a valid email address.',
            'email.unique'   => 'This email is already registered.',
            'status.in'      => 'Status must be either "active" or "inactive".',
        ];
    }

    /**
     * Normalize empty email to null so `nullable` + `unique` work correctly.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('email') && $this->input('email') === '') {
            $this->merge(['email' => null]);
        }
    }
}