<?php

namespace App\Http\Controllers;

use App\Domain\Ordering\Actions\PlaceOrder;
use App\Domain\Ordering\Exceptions\EmptyCart;
use App\Domain\Ordering\Exceptions\InsufficientStock;
use App\Domain\Ordering\Services\CartService;
use App\Domain\Shared\Money;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, CartService $carts): View
    {
        $this->authorize('create', Order::class);

        /** @var User $user */
        $user = $request->user();
        $cart = $carts->forUser($user);
        $shipping = $carts->shippingQuote($cart);

        return view('shop.checkout', [
            'cart' => $cart,
            'shipping' => $shipping,
            'total' => (new Money($cart->subtotal()))->add($shipping),
        ]);
    }

    public function store(Request $request, PlaceOrder $placeOrder): RedirectResponse
    {
        $this->authorize('create', Order::class);

        /** @var User $user */
        $user = $request->user();

        try {
            $order = $placeOrder->handle($user);
        } catch (EmptyCart|InsufficientStock $exception) {
            return redirect()->route('cart.index')->withErrors(['cart' => $exception->getMessage()]);
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('status', 'Order '.$order->number.' committed. Confirmation is on the queue.');
    }
}
