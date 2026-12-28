<?php

namespace Tests\Feature;

use App\Domain\Identity\RoleName;
use App\Domain\Ordering\OrderStatus;
use App\Models\Chat;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CommerceShowcaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_checkout_is_atomic_and_queues_the_pipeline(): void
    {
        $customer = $this->userWithRole(RoleName::Customer);
        $product = Product::factory()->create(['price' => 1000, 'stock' => 2]);

        $this->actingAs($customer)
            ->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($customer)
            ->post(route('checkout.store'))
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'status' => OrderStatus::Fulfilled->value,
            'subtotal' => 2000,
            'shipping' => 99,
        ]);

        $this->assertSame(0, $product->fresh()->stock);
        $this->assertDatabaseCount('inventory_movements', 1);
        $this->assertDatabaseHas('order_events', ['type' => 'order.placed']);
        $this->assertDatabaseHas('order_events', ['type' => 'order.fulfilled']);
    }

    public function test_short_stock_rolls_the_order_back(): void
    {
        $customer = $this->userWithRole(RoleName::Customer);
        $product = Product::factory()->create(['stock' => 1, 'price' => 500]);

        $this->actingAs($customer)->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($customer)
            ->from(route('cart.index'))
            ->post(route('checkout.store'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_catalog_manager_can_edit_stock_and_customer_cannot(): void
    {
        $manager = $this->userWithRole(RoleName::CatalogManager);
        $customer = $this->userWithRole(RoleName::Customer);
        $product = Product::factory()->create(['stock' => 4]);

        $this->actingAs($customer)
            ->patch(route('shop.stock', $product), ['stock' => 9])
            ->assertForbidden();

        $this->actingAs($manager)
            ->patch(route('shop.stock', $product), ['stock' => 9])
            ->assertRedirect();

        $this->assertSame(9, $product->fresh()->stock);
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $buyer = $this->userWithRole(RoleName::Customer);
        $other = $this->userWithRole(RoleName::Customer);
        $product = Product::factory()->create(['stock' => 3, 'price' => 800]);

        $this->actingAs($buyer)->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($buyer)->post(route('checkout.store'));
        $location = (string) $response->headers->get('Location');

        $this->actingAs($other)->get($location)->assertForbidden();
        $this->actingAs($this->userWithRole(RoleName::SupportAgent))->get($location)->assertOk();
    }

    public function test_support_thread_includes_the_agent(): void
    {
        $customer = $this->userWithRole(RoleName::Customer);
        $agent = $this->userWithRole(RoleName::SupportAgent);

        $this->actingAs($customer)->post(route('support.store'))->assertRedirect(route('chats.index'));

        $this->assertDatabaseHas('chats', [
            'purpose' => 'support',
            'created_by' => $customer->id,
        ]);

        $chatId = Chat::query()->where('purpose', 'support')->value('id');

        $this->assertDatabaseHas('chat_user', [
            'chat_id' => $chatId,
            'user_id' => $agent->id,
        ]);
    }

    public function test_hot_catalogue_and_chat_lookups_have_composite_indexes(): void
    {
        $productIndexes = Schema::getIndexes('products');
        $chatMembershipIndexes = Schema::getIndexes('chat_user');
        $attachmentIndexes = Schema::getIndexes('message_attachments');

        $this->assertContains(['status', 'price'], array_column($productIndexes, 'columns'));
        $this->assertContains(['user_id', 'chat_id'], array_column($chatMembershipIndexes, 'columns'));
        $this->assertContains(['message_id'], array_column($attachmentIndexes, 'columns'));
    }

    private function userWithRole(RoleName $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
