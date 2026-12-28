<?php

namespace Tests\Feature;

use App\Domain\Identity\RoleName;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_product_can_be_created_with_a_json_response(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->sync([Role::query()->where('name', RoleName::Admin)->value('id')]);
        Sanctum::actingAs($admin, ['*']);
        Category::query()->create(['name' => 'Mobiles']);

        $attributes = [
            'name' => 'Pixel 10',
            'category' => 'Mobiles',
            'brand' => 'Google',
            'price' => 79999,
            'mrp' => 84999,
            'rating' => 4.5,
            'reviews' => 25,
            'badge' => 'New arrival',
            'image' => 'https://example.com/pixel-10.jpg',
            'description' => 'A sample product.',
            'highlights' => ['OLED display', 'All-day battery'],
            'delivery' => 'Free delivery in 2 days',
        ];

        $response = $this->postJson('/api/v1/products', $attributes);

        $response
            ->assertCreated()
            ->assertJsonPath('message', 'Product created successfully.')
            ->assertJsonPath('data.name', $attributes['name'])
            ->assertJsonPath('data.highlights.0', 'OLED display');

        $this->assertDatabaseHas('products', [
            'name' => $attributes['name'],
            'brand' => $attributes['brand'],
        ]);
    }

    public function test_product_creation_returns_json_validation_errors(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->sync([Role::query()->where('name', RoleName::Admin)->value('id')]);
        Sanctum::actingAs($admin, ['*']);

        $this->postJson('/api/v1/products', [])
            ->assertUnprocessable()
            ->assertJsonStructure([
                'message',
                'errors' => ['name', 'category', 'brand'],
            ]);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_guests_cannot_create_products_through_the_api(): void
    {
        $this->postJson('/api/v1/products', [])->assertUnauthorized();
    }

    public function test_show_returns_json_404_for_an_unknown_product(): void
    {
        $this->getJson('/api/v1/products/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Product not found.']);
    }

    public function test_show_returns_a_product_as_json(): void
    {
        $product = Product::factory()->create([
            'name' => 'Pixel 10',
            'highlights' => ['OLED display'],
        ]);

        $this->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('id', $product->id)
            ->assertJsonPath('name', 'Pixel 10')
            ->assertJsonPath('highlights.0', 'OLED display');
    }

    public function test_blocked_products_are_not_available_through_the_api(): void
    {
        $product = Product::factory()->create(['status' => 'blocked']);

        $this->getJson("/api/v1/products/{$product->id}")->assertNotFound();
        $this->getJson('/api/v1/products')->assertJsonMissing(['id' => $product->id]);
    }
}
