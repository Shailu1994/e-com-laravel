<?php

namespace App\Domain\Ordering\Services;

use App\Domain\Ordering\Shipping\ShippingMethod;
use App\Domain\Shared\Money;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;

final class CartService
{
    public function __construct(private readonly ShippingMethod $shipping)
    {
    }

    public function forUser(User $user): Cart
    {
        $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

        $cart->load(['items.product']);

        return $cart;
    }

    public function add(User $user, Product $product, int $quantity): void
    {
        $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

        $item = CartItem::query()->firstOrNew([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
        ]);

        $item->quantity = min(5, ($item->exists ? $item->quantity : 0) + $quantity);
        $item->save();
    }

    public function updateQuantity(User $user, CartItem $item, int $quantity): void
    {
        $this->assertOwns($user, $item);

        if ($quantity < 1) {
            $item->delete();

            return;
        }

        $item->quantity = min(5, $quantity);
        $item->save();
    }

    public function remove(User $user, CartItem $item): void
    {
        $this->assertOwns($user, $item);
        $item->delete();
    }

    public function shippingQuote(Cart $cart): Money
    {
        return $this->shipping->quote($cart->subtotal());
    }

    public function shippingName(): string
    {
        return $this->shipping->name();
    }

    private function assertOwns(User $user, CartItem $item): void
    {
        $item->loadMissing('cart');

        abort_unless($item->cart !== null && $item->cart->user_id === $user->id, 403);
    }
}
