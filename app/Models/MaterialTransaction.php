<?php

namespace App\Models;

use Database\Factories\MaterialTransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialTransaction extends Model
{
    /** @use HasFactory<MaterialTransactionFactory> */
    use HasFactory;

    public const TYPE_STOCK_IN = 'stock in';

    public const TYPE_STOCK_OUT = 'stock out';

    public const TYPE_RETURN = 'return';

    public const TYPES = [
        self::TYPE_STOCK_IN,
        self::TYPE_STOCK_OUT,
        self::TYPE_RETURN,
    ];

    public const MODE_AUTO = 'auto';

    public const MODE_MANUAL = 'manual';

    public const MODES = [
        self::MODE_AUTO,
        self::MODE_MANUAL,
    ];

    protected $fillable = [
        'material_id',
        'purchase_id',
        'transaction_type',
        'transaction_mode',
        'item_name',
        'unit_type',
        'quantity',
        'amount',
        'transaction_date',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'amount' => 'decimal:2',
            'transaction_date' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /**
     * @return BelongsTo<Purchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }
}
