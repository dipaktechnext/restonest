<?php
namespace App\Http\Requests\Api\Table;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTableReservationRequest extends FormRequest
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
                'required',
                'integer',
                Rule::exists('tenant.tables', 'id')->whereNull('deleted_at'),
            ],
            'number_of_guests' => ['required', 'integer', 'min:1'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'customer_notes' => ['sometimes', 'nullable', 'string', 'max:500'],
            'reservation_date' => ['required', 'date_format:Y-m-d'],
            'reservation_from_time' => ['required'],
            'reservation_to_time' => ['required'],
        ];
    }
}
