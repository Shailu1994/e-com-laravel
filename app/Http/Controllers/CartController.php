<?php

namespace App\Http\Controllers;

use App\Domain\Ordering\Services\CartService;
use App\Domain\Shared\Money;
use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request, CartService $carts): View
    {
        $this->authorize('create', Order::class);

        /** @var User $user */
        $user = $request->user();
        $cart = $carts->forUser($user);
        $shipping = $carts->shippingQuote($cart);

        return view('shop.cart', [
            'cart' => $cart,
            'shipping' => $shipping,
            'shippingName' => $carts->shippingName(),
            'total' => (new Money($cart->subtotal()))->add($shipping),
        ]);
    }

    public function store(StoreCartItemRequest $request, CartService $carts): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $product = Product::query()->where('status', 'active')->findOrFail($request->integer('product_id'));

        $carts->add($user, $product, $request->integer('quantity'));

        return redirect()->route('cart.index')->with('status', 'Added to cart.');
    }

    public function update(UpdateCartItemRequest $request, CartItem $item, CartService $carts): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $carts->updateQuantity($user, $item, $request->integer('quantity'));

        return back();
    }

    public function destroy(Request $request, CartItem $item, CartService $carts): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $carts->remove($user, $item);

        return back();
    }
}
