<?php

namespace App\Http\Requests\Api\Waiter;

use App\Models\Waiter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWaiterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // ✅ route('waiter') is now a STRING because route model binding is off
        $waiterId = $this->route('waiter');

        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],

            'phone' => [
                'sometimes',
                'required',
                'string',
                'regex:/^[0-9+\-\s]{7,20}$/',
                Rule::unique('waiters', 'phone')
                    ->ignore($waiterId)          // ✅ pass ID, not ->id
                    ->whereNull('deleted_at'),
            ],

            'email' => [
                'sometimes',
                'nullable',
                'email:rfc,dns',
                'max:255',
                Rule::unique('waiters', 'email')
                    ->ignore($waiterId)          // ✅ pass ID, not ->id
                    ->whereNull('deleted_at'),
            ],

            'status' => ['sometimes', Rule::in(Waiter::statuses())],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex'  => 'Phone number format is invalid.',
            'phone.unique' => 'This phone number is already registered.',
            'email.unique' => 'This email is already registered.',
            'status.in'    => 'Status must be either "active" or "inactive".',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email') && $this->input('email') === '') {
            $this->merge(['email' => null]);
        }
    }
}