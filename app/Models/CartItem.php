<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_id', 'menu_id', 'variant_id', 'menu_name', 'variant_name',
        'base_price', 'unit_price', 'quantity', 'addons_total', 'line_total', 'notes',
    ];

    protected $casts = [
        'base_price'   => 'decimal:2',
        'unit_price'   => 'decimal:2',
        'addons_total' => 'decimal:2',
        'line_total'   => 'decimal:2',
        'quantity'     => 'integer',
    ];

    public function cart()    { return $this->belongsTo(Cart::class); }
    public function menu()    { return $this->belongsTo(Menu::class); }
    public function variant() { return $this->belongsTo(MenuVariant::class, 'variant_id'); }
    public function addons()  { return $this->hasMany(CartItemAddon::class); }

    public function recalculateLineTotal(): self
    {
        $addonsTotal = (float) $this->addons()->sum('price');
        $lineTotal   = ((float) $this->unit_price + $addonsTotal) * (int) $this->quantity;

        $this->update([
            'addons_total' => $addonsTotal,
            'line_total'   => $lineTotal,
        ]);

        return $this;
    }
}