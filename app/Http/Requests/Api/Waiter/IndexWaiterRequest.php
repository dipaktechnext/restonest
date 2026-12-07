<?php

namespace App\Http\Requests\Api\Waiter;

use App\Models\Waiter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexWaiterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search'       => ['sometimes', 'nullable', 'string', 'max:255'],
            'status'       => ['sometimes', 'nullable', Rule::in(Waiter::statuses())],
            'only_trashed' => ['sometimes', 'boolean'],
            'per_page'     => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function search(): ?string
    {
        return $this->input('search');
    }

    public function status(): ?string
    {
        return $this->input('status');
    }

    public function onlyTrashed(): bool
    {
        return $this->boolean('only_trashed');
    }

    public function perPage(): int
    {
        return (int) $this->input('per_page', 15);
    }

    public function filters(): array
    {
        return [
            'search'       => $this->search(),
            'status'       => $this->status(),
            'only_trashed' => $this->onlyTrashed(),
        ];
    }
}