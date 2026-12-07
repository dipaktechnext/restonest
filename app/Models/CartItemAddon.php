<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartItemAddon extends Model
{
    use HasFactory;

    protected $fillable = ['cart_item_id', 'addon_id', 'addon_name', 'price'];
    protected $casts    = ['price' => 'decimal:2'];

    public function cartItem() { return $this->belongsTo(CartItem::class); }
    public function addon()    { return $this->belongsTo(MenuAddon::class); }
}