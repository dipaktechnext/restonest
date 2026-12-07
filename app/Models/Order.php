<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_id',
        'InvoiceNumber',   // ← snake_case, matches the DB column
        'invoice_year',
    ];

    protected $casts = [
        'invoice_year' => 'integer',
    ];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class, 'cart_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payments::class);   // singular
    }

    public function items(): HasManyThrough
    {
        return $this->hasManyThrough(
            CartItem::class,   // related
            Cart::class,       // through
            'id',              // FK on carts that joins to orders.cart_id
            'cart_id',         // FK on cart_items → carts.id
            'cart_id',         // local key on orders
            'id'               // local key on carts
        );
    }
}