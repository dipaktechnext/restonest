<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    // ⚠️ $connection MAT likho — default (tenant) use karega

    protected $fillable = [
        'name',
        'phone',
    ];

    protected $casts = [
        'points' => 'decimal:2',
    ];

    public function carts()
    {
        return $this->hasMany(Cart::class);
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%");
        });
    }

    public function scopeByPhone($query, string $phone)
    {
        return $query->where('phone', $phone);
    }

    public static function findOrCreateByPhone(string $phone, ?string $name = null): self
    {
        return static::firstOrCreate(
            ['phone' => $phone],
            ['name' => $name ?? 'Walk-in Customer']
        );
    }

    /**
     * Total orders count.
     */
    public function getTotalOrdersAttribute(): int
    {
        return $this->carts()->where('status', Cart::STATUS_ORDERED)->count();
    }

    /**
     * Total spent (completed orders ka total).
     */
    public function getTotalSpentAttribute(): float
    {
        return (float) $this->carts()
            ->where('status', Cart::STATUS_ORDERED)
            ->sum('total');
    }

    /**
     * Last order date.
     */
    public function getLastOrderAtAttribute()
    {
        return $this->carts()
            ->where('status', Cart::STATUS_ORDERED)
            ->latest()
            ->value('created_at');
    }
}
