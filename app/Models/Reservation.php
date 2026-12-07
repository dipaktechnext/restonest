<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'table_id',
        'customer_name',
        'customer_phone',
        'customer_notes',
        'reservation_date',
        'reservation_from_time',
        'reservation_to_time',
        'number_of_guests',
    ];

    protected function casts(): array
    {
        return [
            'reservation_date' => 'date:Y-m-d',
            'number_of_guests' => 'integer',
        ];
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }
}
