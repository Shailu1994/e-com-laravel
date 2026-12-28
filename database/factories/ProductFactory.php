<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $price = fake()->numberBetween(999, 169900);

        return [
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####??')),
            'slug' => fake()->unique()->slug(),
            'stock' => 20,
            'status' => 'active',
            'name' => fake()->words(3, true),
            'category' => fake()->randomElement(['Mobiles', 'Laptops', 'Audio', 'Wearables']),
            'brand' => fake()->company(),
            'price' => $price,
            'mrp' => fake()->numberBetween($price, $price + 20000),
            'rating' => fake()->randomFloat(1, 3, 5),
            'reviews' => fake()->numberBetween(0, 10000),
            'badge' => fake()->randomElement(['Bestseller', 'Top rated', 'Great value']),
            'image' => fake()->imageUrl(),
            'description' => fake()->sentence(),
            'highlights' => fake()->sentences(3),
            'delivery' => fake()->randomElement(['Free delivery by tomorrow', 'Free delivery in 2 days']),
        ];
    }
}
