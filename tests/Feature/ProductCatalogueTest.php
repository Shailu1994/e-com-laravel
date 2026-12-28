<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_can_be_seeded_from_json_and_returned_by_the_api(): void
    {
        $this->seed(ProductSeeder::class);
        $this->seed(ProductSeeder::class);

        $this->assertDatabaseCount('products', 50);

        $response = $this->getJson('/api/v1/products');

        $response
            ->assertOk()
            ->assertJsonCount(50)
            ->assertJsonPath('0.id', 1)
            ->assertJsonPath('0.name', 'Galaxy A55 5G (8 GB RAM, 128 GB)')
            ->assertJsonPath('0.highlights.0', '6.6-inch FHD+ AMOLED display');

        $this->assertSame(50, Product::query()->count());
    }
}
