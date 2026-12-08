<?php

namespace App\Models;

use Database\Factories\MaterialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    /** @use HasFactory<MaterialFactory> */
    use HasFactory;

    public const UNIT_TYPES = ['kg', 'gram', 'litere', 'ML', 'piece', 'packet'];

    protected $fillable = [
        'item_name',
        'unit_type',
        'initial_stock',
    ];

    protected function casts(): array
    {
        return [
            'initial_stock' => 'decimal:3',
        ];
    }

    /**
     * @return HasMany<MaterialTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(MaterialTransaction::class);
    }
}
