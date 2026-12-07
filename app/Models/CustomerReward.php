<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerReward extends Model
{
    public const ENTRY_TYPE_CREDIT = 'Credit';

    public const ENTRY_TYPE_DEBIT = 'Debit';

    protected $connection = 'tenant';

    protected $fillable = [
        'customer_id',
        'points',
        'entry_type',
        'reference',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
