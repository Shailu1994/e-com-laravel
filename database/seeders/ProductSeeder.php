<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use JsonException;
use RuntimeException;

class ProductSeeder extends Seeder
{
    /**
     * Seed products from the bundled JSON catalogue.
     *
     * @throws JsonException
     */
    public function run(): void
    {
        $path = storage_path('app/data/products.json');

        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("Products data is missing or unreadable at [{$path}].");
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException("Unable to read products data at [{$path}].");
        }

        $products = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($products) || ! array_is_list($products)) {
            throw new RuntimeException('Products data must be a JSON list.');
        }

        foreach ($products as $attributes) {
            if (! is_array($attributes) || ! isset($attributes['id']) || ! is_int($attributes['id']) || $attributes['id'] < 1) {
                throw new RuntimeException('Each product must be an object with a positive integer id.');
            }

            $product = Product::factory()->make(Arr::except($attributes, ['id']));
            $product->id = $attributes['id'];

            Product::query()->updateOrCreate(
                ['id' => $attributes['id']],
                $product->toArray(),
            );

            Category::query()->firstOrCreate(['name' => $product->category]);
        }
    }
}
