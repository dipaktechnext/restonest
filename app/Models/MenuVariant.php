<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuVariant extends Model
{
    use HasFactory;
    protected $fillable = [
        'menu_id',
        'name',
        'price',
        'is_active',
    ];

    protected $casts = [
        'price'      => 'decimal:2',
        'is_active'  => 'boolean',
    ];
    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class, 'variant_id');
    }

    
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    protected static function booted(): void
    {
        static::saving(function ($variant) {
            if ($variant->is_default && $variant->menu_id) {
                static::where('menu_id', $variant->menu_id)
                    ->when($variant->id, fn($q) => $q->where('id', '!=', $variant->id))
                    ->update(['is_default' => false]);
            }
        });
    }

    public function getLabelAttribute(): string
    {
        return "{$this->name} (₹" . number_format($this->price, 2) . ")";
    }
}