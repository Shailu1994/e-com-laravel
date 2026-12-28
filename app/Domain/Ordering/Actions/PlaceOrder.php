<?php

namespace App\Domain\Ordering\Actions;

use App\Domain\Ordering\Events\OrderPlaced;
use App\Domain\Ordering\Exceptions\EmptyCart;
use App\Domain\Ordering\Exceptions\InsufficientStock;
use App\Domain\Ordering\OrderStatus;
use App\Domain\Ordering\Shipping\ShippingMethod;
use App\Domain\Shared\Money;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One use case, one transaction: order, stock, and the audit trail commit together or not at all.
 */
final class PlaceOrder
{
    public function __construct(private readonly ShippingMethod $shipping)
    {
    }

    public function handle(User $customer): Order
    {
        $order = DB::transaction(function () use ($customer): Order {
            $cart = Cart::query()
                ->where('user_id', $customer->id)
                ->with('items')
                ->lockForUpdate()
                ->first();

            if ($cart === null || $cart->items->isEmpty()) {
                throw EmptyCart::make();
            }

            $productIds = $cart->items->pluck('product_id')->map(fn (mixed $id): int => (int) $id)->sort()->values();

            /** @var Collection<int, Product> $products */
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;

            foreach ($cart->items as $item) {
                $product = $products->get($item->product_id);

                if ($product === null || $product->status !== 'active') {
                    throw InsufficientStock::forProduct($item->product_id.' (missing)', $item->quantity, 0);
                }

                if ($product->stock < $item->quantity) {
                    throw InsufficientStock::forProduct($product->name, $item->quantity, $product->stock);
                }

                $subtotal += $product->price * $item->quantity;
            }

            $shipping = $this->shipping->quote($subtotal);

            $order = Order::query()->create([
                'user_id' => $customer->id,
                'number' => 'EC-'.Str::upper(Str::random(8)),
                'status' => OrderStatus::Placed,
                'subtotal' => $subtotal,
                'shipping' => $shipping->amount,
                'total' => $subtotal + $shipping->amount,
                'placed_at' => now(),
            ]);

            foreach ($cart->items as $item) {
                /** @var Product $product */
                $product = $products->get($item->product_id);
                $this->takeStock($order, $product, $item);
            }

            $cart->items()->delete();

            OrderEvent::record(
                $order,
                'order.placed',
                'Checkout committed in one transaction. Stock, lines, and this event were written together.',
            );

            return $order;
        });

        OrderPlaced::dispatch($order);

        return $order->load('items');
    }

    private function takeStock(Order $order, Product $product, CartItem $item): void
    {
        $line = (new Money($product->price))->multiply($item->quantity);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'name' => $product->name,
            'unit_price' => $product->price,
            'quantity' => $item->quantity,
            'line_total' => $line->amount,
        ]);

        $product->stock -= $item->quantity;
        $product->save();

        InventoryMovement::query()->create([
            'product_id' => $product->id,
            'order_id' => $order->id,
            'delta' => -$item->quantity,
            'reason' => 'order.placed',
        ]);
    }
}
