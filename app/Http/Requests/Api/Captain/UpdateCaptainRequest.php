<?php

namespace App\Http\Requests\Api\Captain;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCaptainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $tenantId = $this->attributes->get('tenant_id');
        $captain = is_string($tenantId)
            ? User::query()
                ->whereKey($this->route('captain'))
                ->where('tenant_id', $tenantId)
                ->where('user_type', 'captain_account')
                ->first()
            : null;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email:rfc',
                'max:255',
                Rule::unique(User::class, 'email')->ignore($captain),
                Rule::unique('tenant.users', 'email')->ignore($captain),
            ],
            'phone' => ['sometimes', 'required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'password' => ['sometimes', 'required', 'string', 'min:12', 'max:255', 'confirmed'],
        ];
    }
}
