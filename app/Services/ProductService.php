<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ProductService
{
    /**
     * @return Collection<int, Product>
     */
    public function all(): Collection
    {
        return Product::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->get([
                'id',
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
            ]);
    }

    public function find(int $id): ?Product
    {
        return Product::query()->where('status', 'active')->find($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Product
    {
        return DB::transaction(function () use ($attributes): Product {
            $product = Product::query()->create($attributes);
            Category::query()->firstOrCreate(['name' => $product->category]);

            return $product;
        });
    }
}
