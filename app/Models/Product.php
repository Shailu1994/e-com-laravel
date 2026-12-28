<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $category
 * @property string $brand
 * @property int $price
 * @property int $mrp
 * @property float $rating
 * @property int $reviews
 * @property string $badge
 * @property string $image
 * @property string $description
 * @property array<int, string> $highlights
 * @property string $delivery
 * @property string|null $sku
 * @property string|null $slug
 * @property int $stock
 * @property string $status
 */
#[Fillable([
    'name',
    'category',
    'brand',
    'price',
    'mrp',
    'rating',
    'reviews',
    'badge',
    'image',
    'description',
    'highlights',
    'delivery',
    'sku',
    'slug',
    'stock',
    'status',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'mrp' => 'integer',
            'rating' => 'float',
            'reviews' => 'integer',
            'highlights' => 'array',
            'stock' => 'integer',
        ];
    }

    public function inStock(): bool
    {
        return $this->status === 'active' && $this->stock > 0;
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
