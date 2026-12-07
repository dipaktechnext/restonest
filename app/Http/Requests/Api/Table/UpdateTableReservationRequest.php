<?php
namespace App\Http\Requests\Api\Table;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class UpdateTableReservationRequest extends FormRequest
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
            'table_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('tenant.tables', 'id')->whereNull('deleted_at'),
            ],
            'number_of_guests' => ['sometimes', 'required', 'integer', 'min:1'],
            'customer_name' => ['sometimes', 'required', 'string', 'max:255'],
            'customer_phone' => ['sometimes', 'required', 'string', 'max:20'],
            'customer_notes' => ['sometimes', 'nullable', 'string', 'max:500'],
            'reservation_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'reservation_from_time' => ['sometimes', 'required', 'date_format:H:i:s'],
            'reservation_to_time' => ['sometimes', 'required', 'date_format:H:i:s'],
        ];
    }
}
