<?php

use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminRoleController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatAttachmentController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatMemberController;
use App\Http\Controllers\ChatMessageController;
use App\Http\Controllers\ChatReadController;
use App\Http\Controllers\ChatTypingController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\ShowcaseController;
use App\Http\Controllers\SupportDeskController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('shop', [ShopController::class, 'index'])->name('shop.index');
    Route::get('shop/{product}', [ShopController::class, 'show'])->name('shop.show');
    Route::patch('shop/{product}/stock', [ShopController::class, 'updateStock'])->name('shop.stock');

    Route::get('cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('cart/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('cart/{item}', [CartController::class, 'destroy'])->name('cart.destroy');

    Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');

    Route::get('support', [SupportDeskController::class, 'index'])->name('support.index');
    Route::post('support', [SupportDeskController::class, 'store'])->name('support.store');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('products', [AdminProductController::class, 'index'])
            ->middleware('can:catalog.view')
            ->name('products.index');
        Route::get('products/create', [AdminProductController::class, 'create'])
            ->middleware('can:catalog.manage')
            ->name('products.create');
        Route::post('products', [AdminProductController::class, 'store'])
            ->middleware('can:catalog.manage')
            ->name('products.store');
        Route::get('products/{product}/edit', [AdminProductController::class, 'edit'])
            ->middleware('can:catalog.manage')
            ->name('products.edit');
        Route::put('products/{product}', [AdminProductController::class, 'update'])
            ->middleware('can:catalog.manage')
            ->name('products.update');
        Route::patch('products/{product}/status', [AdminProductController::class, 'toggleStatus'])
            ->middleware('can:catalog.manage')
            ->name('products.status');
        Route::delete('products/{product}', [AdminProductController::class, 'destroy'])
            ->middleware('can:catalog.delete')
            ->name('products.destroy');

        Route::get('categories', [AdminCategoryController::class, 'index'])
            ->middleware('can:catalog.manage')
            ->name('categories.index');
        Route::post('categories', [AdminCategoryController::class, 'store'])
            ->middleware('can:catalog.manage')
            ->name('categories.store');
        Route::put('categories/{category}', [AdminCategoryController::class, 'update'])
            ->middleware('can:catalog.manage')
            ->name('categories.update');
        Route::delete('categories/{category}', [AdminCategoryController::class, 'destroy'])
            ->middleware('can:catalog.manage')
            ->name('categories.destroy');

        Route::get('users', [AdminUserController::class, 'index'])
            ->middleware('can:users.manage')
            ->name('users.index');
        Route::put('users/{user}/role', [AdminUserController::class, 'updateRole'])
            ->middleware('can:users.manage')
            ->name('users.role');
        Route::patch('users/{user}/status', [AdminUserController::class, 'toggleBlocked'])
            ->middleware('can:users.manage')
            ->name('users.status');

        Route::get('roles', [AdminRoleController::class, 'index'])
            ->middleware('can:roles.manage')
            ->name('roles.index');
        Route::put('roles/{role}', [AdminRoleController::class, 'update'])
            ->middleware('can:roles.manage')
            ->name('roles.update');
    });

    Route::prefix('showcase')->name('showcase.')->group(function () {
        Route::get('optimisation', [ShowcaseController::class, 'optimisation'])->name('optimisation');
        Route::get('patterns', [ShowcaseController::class, 'patterns'])->name('patterns');
        Route::get('solid', [ShowcaseController::class, 'solid'])->name('solid');
        Route::get('indexes', [ShowcaseController::class, 'indexes'])->name('indexes');
        Route::get('security', [ShowcaseController::class, 'security'])->name('security');
        Route::get('psr', [ShowcaseController::class, 'psr'])->name('psr');
        Route::get('acid', [ShowcaseController::class, 'acid'])->name('acid');
        Route::get('queues', [ShowcaseController::class, 'queues'])->name('queues');
        Route::post('queues/work', [ShowcaseController::class, 'workQueue'])->name('queues.work');
        Route::get('ddd', [ShowcaseController::class, 'ddd'])->name('ddd');
        Route::get('events', [ShowcaseController::class, 'events'])->name('events');
        Route::get('rbac', [ShowcaseController::class, 'rbac'])->name('rbac');
        Route::get('authorization', [ShowcaseController::class, 'authorization'])->name('authorization');
    });

    Route::get('chats', [ChatController::class, 'index'])->name('chats.index');
    Route::get('chats/inbox', [ChatController::class, 'inbox'])->name('chats.inbox');
    Route::post('chats', [ChatController::class, 'store'])->name('chats.store');
    Route::get('chats/{chat}', [ChatController::class, 'show'])->name('chats.show');
    Route::post('chats/{chat}/members', [ChatMemberController::class, 'store'])->name('chats.members.store');
    Route::get('chats/{chat}/messages', [ChatMessageController::class, 'index'])->name('chats.messages.index');
    Route::post('chats/{chat}/messages', [ChatMessageController::class, 'store'])->name('chats.messages.store');
    Route::post('chats/{chat}/read', [ChatReadController::class, 'store'])->name('chats.read.store');
    Route::post('chats/{chat}/typing', [ChatTypingController::class, 'store'])->name('chats.typing.store');
    Route::get('chats/{chat}/attachments/{attachment}', [ChatAttachmentController::class, 'show'])
        ->name('chats.attachments.show');
});

require __DIR__.'/settings.php';
