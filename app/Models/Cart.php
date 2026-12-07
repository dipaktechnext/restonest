<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cart extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'order_type', 'table_id', 'waiter_id', 'waiter_name',
        'customer_id', 'discount_type', 'discount_value', 'discount_amount',
        'tax_percent', 'tax_amount', 'subtotal', 'total', 'status', 'notes',
    ];

    protected $casts = [
        'discount_value'  => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_percent'     => 'decimal:2',
        'tax_amount'      => 'decimal:2',
        'subtotal'        => 'decimal:2',
        'total'           => 'decimal:2',
    ];

    public const TYPE_DINE_IN  = 'dine_in';
    public const TYPE_TAKEAWAY = 'takeaway';
    public const TYPE_DELIVERY = 'delivery';

    public const STATUS_ACTIVE    = 'active';
    public const STATUS_ORDERED   = 'ordered';
    public const STATUS_CANCELLED = 'cancelled';

    public const DISCOUNT_PERCENT = 'percent';
    public const DISCOUNT_FLAT    = 'flat';

    // ── Relations ──
    public function items()    { return $this->hasMany(CartItem::class); }
    public function table()    { return $this->belongsTo(RestaurantTable::class, 'table_id'); }
    public function waiter()   { return $this->belongsTo(Waiter::class); }
    public function customer() { return $this->belongsTo(Customer::class); }

    // ── Scopes ──
    public function scopeActive($q)  { return $q->where('status', self::STATUS_ACTIVE); }
    public function scopeOrdered($q) { return $q->where('status', self::STATUS_ORDERED); }

    // ── Recalculate ──
    public function recalculate(): self
    {
        $subtotal = (float) $this->items()->sum('line_total');

        if ($this->discount_type === self::DISCOUNT_PERCENT) {
            $discountAmount = round(($subtotal * (float) $this->discount_value) / 100, 2);
        } else {
            $discountAmount = round((float) $this->discount_value, 2);
        }

        $discountAmount = min($discountAmount, $subtotal);   // 54
        $afterDiscount  = $subtotal - $discountAmount;      // 80 - 54 = 26
        $taxAmount      = round(($afterDiscount * (float) $this->tax_percent) / 100, 2);   // 26 * 5% = 1.3


        // Discount and tax calculations:
        $discountAmountGst = round(($discountAmount * (float) $this->tax_percent) / 100, 2); // 54 * 5% = 2.7
        $total          = $afterDiscount + $taxAmount + $discountAmountGst; // 26 + 1.3 + 2.7 = 30

        $this->update([
            'subtotal'        => $subtotal,
            'discount_amount' => $discountAmount,
            'tax_amount'      => $taxAmount,
            'total'           => $total,
        ]);

        return $this;
    }

    // ── User-based (old, keep if still used for takeaway/delivery) ──
    public static function activeFor(int $userId): ?self
    {
        return static::where('user_id', $userId)
            ->where('status', self::STATUS_ACTIVE)
            ->latest()
            ->first();
    }

    public static function getOrCreateFor(int $userId): self
    {
        return static::activeFor($userId) ?? static::create([
            'user_id'        => $userId,
            'order_type'     => self::TYPE_DINE_IN,
            'status'         => self::STATUS_ACTIVE,
            'discount_type'  => self::DISCOUNT_PERCENT,
            'discount_value' => 0,
        ]);
    }

    // ── Table-based (NEW) ──
    public static function activeForTable(int $tableId): ?self
    {
        return static::where('table_id', $tableId)
            ->where('status', self::STATUS_ACTIVE)
            ->latest('id')
            ->first();
    }

    public static function getOrCreateForTable(int $tableId): self
    {
        return static::activeForTable($tableId) ?? static::create([
            'table_id'       => $tableId,
            'order_type'     => self::TYPE_DINE_IN,
            'status'         => self::STATUS_ACTIVE,
            'discount_type'  => self::DISCOUNT_PERCENT,
            'discount_value' => 0,
            'tax_percent'    => 0,
        ]);
    }
    
    public function order(){
    return $this->hasOne(Order::class, 'cart_id');
    }
}