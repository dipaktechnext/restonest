<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Menu extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'category_id',
        'name',
        'image',
        'price',
        'type',
        'is_available',
        
    ];

    protected $casts = [
        'price'        => 'decimal:2',
        'is_available' => 'boolean',
        
    ];

  
    public const TYPE_VEG    = 'VEG';
    public const TYPE_NONVEG = 'NONVEG';

    public static function types(): array
    {
        return [self::TYPE_VEG, self::TYPE_NONVEG];
    }

    protected static function booted(): void
    {
        
    }

    
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function variants()
    {
        return $this->hasMany(MenuVariant::class);
    }

    public function addons()
    {
        return $this->hasMany(MenuAddon::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }
    

    public function scopeAvailable($query)
    {
        return $query->where('is_available', true)->where('is_active', true);
    }

    public function scopeVeg($query)
    {
        return $query->where('type', self::TYPE_VEG);
    }

    public function scopeNonVeg($query)
    {
        return $query->where('type', self::TYPE_NONVEG);
    }

    public function scopeForCategory($query, int $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }
    public function isVeg(): bool
    {
        return $this->type === self::TYPE_VEG;
    }

    public function isNonVeg(): bool
    {
        return $this->type === self::TYPE_NONVEG;
    }

    public function isAvailable(): bool
    {
        return $this->is_available;
    }

    /**
     * Default variant (ya pehla variant) ka price.
     * Agar koi variant nahi hai, toh base price.
     */
    public function getStartingPriceAttribute()
    {
        $defaultVariant = $this->variants->firstWhere('is_default', true)
            ?? $this->variants->sortBy('sort_order')->first();

        return $defaultVariant ? (float) $defaultVariant->price : (float) $this->price;
    }
}