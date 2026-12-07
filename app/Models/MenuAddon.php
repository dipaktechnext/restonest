<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuAddon extends Model
{
    use HasFactory;

    // ⚠️ $connection MAT likho — default (tenant) use karega

    protected $fillable = [
        'menu_id',
        'name',
        'price',
        'is_active',
    ];

    protected $casts = [
        'price'     => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order'=> 'integer',
    ];
    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function cartItemAddons()
    {
        return $this->hasMany(CartItemAddon::class, 'addon_id');
    }
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForMenu($query, int $menuId)
    {
        return $query->where('menu_id', $menuId);
    }
    public function getLabelAttribute(): string
    {
        return "{$this->name} (+₹" . number_format($this->price, 2) . ")";
    }
}