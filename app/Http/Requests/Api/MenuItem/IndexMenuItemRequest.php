<?php
namespace App\Http\Requests\Api\MenuItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // tighten later if you use policies
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('type')) {
            $this->merge(['type' => strtoupper($this->type)]);
        }
    }

    public function rules(): array
    {
        return [
            'category_id' => [
                'sometimes',
                'integer',
                'min:1',
                Rule::exists('tenant.categories', 'id')->whereNull('deleted_at'),
            ],
            'type' => [
                'sometimes',
                'string',
                Rule::in(['VEG', 'NONVEG', 'BOTH']),
            ],
        ];
    }

    // Small helpers so the controller stays tidy
    public function categoryId(): ?int
    {
        return $this->validated('category_id');
    }

    public function type(): ?string
    {
        return $this->validated('type');
    }
}