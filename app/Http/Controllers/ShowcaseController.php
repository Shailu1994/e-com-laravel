<?php

namespace App\Http\Controllers;

use App\Domain\Identity\PermissionName;
use App\Domain\Ordering\Actions\ProveTransactionRollback;
use App\Domain\Ordering\Shipping\ShippingMethod;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ShowcaseController extends Controller
{
    public function optimisation(): View
    {
        $this->authorizeArchitecture();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $products = Product::query()
            ->select(['id', 'name', 'category', 'price', 'stock'])
            ->where('status', 'active')
            ->orderBy('price')
            ->limit(8)
            ->get();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        return view('showcase.optimisation', [
            'products' => $products,
            'queries' => $queries,
        ]);
    }

    public function patterns(Request $request, ShippingMethod $shipping): View
    {
        $this->authorizeArchitecture();

        $subtotal = max(0, $request->integer('subtotal', 24999));

        return view('showcase.patterns', [
            'subtotal' => $subtotal,
            'quote' => $shipping->quote($subtotal),
            'method' => $shipping->name(),
        ]);
    }

    public function solid(): View
    {
        $this->authorizeArchitecture();

        return view('showcase.solid');
    }

    public function indexes(Request $request): View
    {
        $this->authorizeArchitecture();

        $category = $request->string('category')->toString();
        $max = $request->filled('max') ? $request->integer('max') : null;

        DB::flushQueryLog();
        DB::enableQueryLog();

        $products = Product::query()
            ->select(['id', 'name', 'category', 'price', 'stock'])
            ->where('status', 'active')
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($max !== null, fn ($query) => $query->where('price', '<=', $max))
            ->orderBy('price')
            ->limit(12)
            ->get();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        return view('showcase.indexes', [
            'tables' => [
                'products' => Schema::getIndexes('products'),
                'chats' => Schema::getIndexes('chats'),
                'chat_user' => Schema::getIndexes('chat_user'),
                'messages' => Schema::getIndexes('messages'),
                'message_attachments' => Schema::getIndexes('message_attachments'),
                'orders' => Schema::getIndexes('orders'),
                'order_items' => Schema::getIndexes('order_items'),
                'order_events' => Schema::getIndexes('order_events'),
                'cart_items' => Schema::getIndexes('cart_items'),
                'inventory_movements' => Schema::getIndexes('inventory_movements'),
            ],
            'products' => $products,
            'queries' => $queries,
            'categories' => Product::query()->where('status', 'active')->distinct()->orderBy('category')->pluck('category'),
            'category' => $category,
            'max' => $max,
        ]);
    }

    public function security(Request $request): View
    {
        $this->authorizeArchitecture();

        /** @var User $user */
        $user = $request->user();

        return view('showcase.security', [
            'checks' => [
                'Authenticated session' => $user->email,
                'Email verified' => $user->hasVerifiedEmail() ? 'yes' : 'no',
                'Password is hashed, never stored plain' => 'cast on User',
                'Mass assignment uses #[Fillable]' => 'User, Product, Order',
                'CSRF token on state-changing forms' => 'Laravel web middleware',
                'Routes sit behind auth and verified' => 'yes',
                'Policies gate catalogue and orders' => 'ProductPolicy, OrderPolicy, ChatPolicy',
                'Gates map each permission' => 'AppServiceProvider',
                'Uploads stay on a private disk' => 'chat attachments',
                'Destructive database commands blocked in production' => 'AppServiceProvider',
            ],
        ]);
    }

    public function psr(): View
    {
        $this->authorizeArchitecture();

        return view('showcase.psr');
    }

    public function acid(ProveTransactionRollback $proof): View
    {
        $this->authorizeArchitecture();

        $product = Product::query()->where('status', 'active')->orderBy('id')->first();
        $result = $product !== null ? $proof->handle($product) : null;

        return view('showcase.acid', [
            'product' => $product,
            'result' => $result,
        ]);
    }

    public function queues(): View
    {
        $this->authorizeArchitecture();

        return view('showcase.queues', [
            'pending' => DB::table('jobs')->count(),
            'failed' => DB::table('failed_jobs')->count(),
            'events' => OrderEvent::query()->latest('id')->limit(12)->get(),
            'canRun' => auth()->user()?->can('queues.manage') ?? false,
        ]);
    }

    public function workQueue(): RedirectResponse
    {
        abort_unless(auth()->user()?->can('queues.manage') ?? false, 403);

        Artisan::call('queue:work', [
            '--once' => true,
            '--stop-when-empty' => true,
            '--tries' => 1,
        ]);

        return back()->with('status', trim(Artisan::output()) !== '' ? trim(Artisan::output()) : 'Queue worker ran once.');
    }

    public function ddd(): View
    {
        $this->authorizeArchitecture();

        return view('showcase.ddd');
    }

    public function events(): View
    {
        $this->authorizeArchitecture();

        return view('showcase.events', [
            'events' => OrderEvent::query()->with('order:id,number')->latest('id')->limit(20)->get(),
            'orders' => Order::query()->latest('id')->limit(8)->get(['id', 'number', 'status']),
        ]);
    }

    public function rbac(): View
    {
        $this->authorizeArchitecture();

        return view('showcase.rbac', [
            'roles' => Role::query()->with(['permissions', 'users:id,name,email'])->orderBy('id')->get(),
            'permissions' => Permission::query()->orderBy('name')->get(),
        ]);
    }

    public function authorization(Request $request): View
    {
        $this->authorizeArchitecture();

        /** @var User $user */
        $user = $request->user();
        $product = Product::query()->where('status', 'active')->first();
        $order = Order::query()->latest('id')->first();

        $checks = [
            'catalog.view' => Gate::inspect('catalog.view'),
            'catalog.manage' => Gate::inspect('catalog.manage'),
            'orders.place' => Gate::inspect('orders.place'),
            'orders.view-any' => Gate::inspect('orders.view-any'),
            'support.handle' => Gate::inspect('support.handle'),
            'queues.manage' => Gate::inspect('queues.manage'),
        ];

        return view('showcase.authorization', [
            'user' => $user,
            'roles' => $user->roles->map(fn (Role $role): string => $role->name->label())->all(),
            'checks' => $checks,
            'productAllowed' => $product !== null && Gate::allows('update', $product),
            'orderAllowed' => $order !== null && Gate::allows('view', $order),
            'product' => $product,
            'order' => $order,
        ]);
    }

    private function authorizeArchitecture(): void
    {
        abort_unless(auth()->user()?->can(PermissionName::ArchitectureView->value) ?? false, 403);
    }
}
