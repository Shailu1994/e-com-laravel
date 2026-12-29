<?php

namespace Tests\Feature;

use App\Domain\Identity\PermissionName;
use App\Domain\Identity\RoleName;
use App\Domain\Ordering\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_admin_can_create_and_block_a_product_but_catalog_manager_cannot_delete_it(): void
    {
        $admin = $this->userWithRole(RoleName::Admin);
        $manager = $this->userWithRole(RoleName::CatalogManager);
        $category = Category::query()->create(['name' => 'Mobiles']);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Test phone',
            'category' => $category->name,
            'brand' => 'Test brand',
            'price' => 1000,
            'mrp' => 1200,
            'stock' => 5,
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::query()->firstOrFail();

        $this->actingAs($manager)
            ->patch(route('admin.products.status', $product))
            ->assertRedirect();
        $this->assertSame('blocked', $product->fresh()->status);

        $this->actingAs($manager)
            ->delete(route('admin.products.destroy', $product))
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_products_with_order_history_cannot_be_permanently_deleted(): void
    {
        $admin = $this->userWithRole(RoleName::Admin);
        $product = Product::factory()->create();
        $order = Order::query()->create([
            'user_id' => User::factory()->create()->id,
            'number' => 'EC-DELETE01',
            'status' => OrderStatus::Placed,
            'subtotal' => 100,
            'shipping' => 0,
            'total' => 100,
            'placed_at' => now(),
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'name' => $product->name,
            'unit_price' => 100,
            'quantity' => 1,
            'line_total' => 100,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertSessionHasErrors('product');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_category_rename_updates_catalogue_and_used_category_cannot_be_deleted(): void
    {
        $admin = $this->userWithRole(RoleName::Admin);
        $category = Category::query()->create(['name' => 'Old name']);
        $product = Product::factory()->create(['category' => 'Old name']);

        $this->actingAs($admin)->put(route('admin.categories.update', $category), [
            'name' => 'New name',
        ])->assertRedirect();

        $this->assertSame('New name', $product->fresh()->category);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('category');
    }

    public function test_admin_can_block_users_and_blocked_users_cannot_continue_their_session(): void
    {
        $admin = $this->userWithRole(RoleName::Admin);
        $customer = $this->userWithRole(RoleName::Customer);

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $customer))
            ->assertRedirect();

        $this->actingAs($customer->fresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertNotNull($customer->fresh()->blocked_at);
    }

    public function test_role_permissions_are_editable_and_admin_pages_are_protected(): void
    {
        $admin = $this->userWithRole(RoleName::Admin);
        $customer = $this->userWithRole(RoleName::Customer);
        $customerRole = Role::query()->where('name', RoleName::Customer)->firstOrFail();

        $this->actingAs($customer)->get(route('admin.users.index'))->assertForbidden();

        $this->actingAs($admin)->put(route('admin.roles.update', $customerRole), [
            'permissions' => [PermissionName::CatalogView->value, PermissionName::SupportOpen->value],
        ])->assertRedirect();

        $this->seed(RbacSeeder::class);

        $this->assertEqualsCanonicalizing(
            [PermissionName::CatalogView, PermissionName::SupportOpen],
            $customerRole->fresh()->permissions->pluck('name')->all(),
        );
    }

    public function test_admin_management_pages_render_and_admin_navigation_is_hidden_from_customers(): void
    {
        $admin = $this->userWithRole(RoleName::Admin);

        $this->actingAs($admin)->get(route('admin.products.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.categories.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.roles.index'))->assertOk();

        $customer = $this->userWithRole(RoleName::Customer);
        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Administration')
            ->assertDontSee('Architecture showcase')
            ->assertDontSee('Repository')
            ->assertDontSee('Documentation');
    }

    private function userWithRole(RoleName $roleName): User
    {
        $user = User::factory()->create();
        $user->roles()->sync([Role::query()->where('name', $roleName)->value('id')]);

        return $user;
    }
}
