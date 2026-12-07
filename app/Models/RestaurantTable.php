<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RestaurantTable extends Model
{
    use SoftDeletes;

    protected $table = 'tables';

    protected $connection = 'tenant';

    protected $fillable = [
        'table_number',
        'name',
        'seating_capacity',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'seating_capacity' => 'integer',
        ];
    }
}
