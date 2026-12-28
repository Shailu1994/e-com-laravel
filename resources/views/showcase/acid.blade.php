<x-page title="ACID checkout" intro="Atomicity: a failed payment undoes the stock write. Consistency: stock cannot go below the quantity sold. Isolation: rows are locked with lockForUpdate. Durability: a committed order survives in orders, order_items, and inventory_movements.">
    @if ($product && $result)
        <div class="rounded-xl border border-zinc-200 p-4 text-sm dark:border-zinc-700">
            <p>Demo product: {{ $product->name }}</p>
            <p class="mt-2">Stock before the aborted write: {{ $result['before'] }}</p>
            <p>Stock after rollback: {{ $result['after'] }}</p>
            <p class="mt-2 font-medium">{{ $result['rolled_back'] && $result['before'] === $result['after'] ? 'Rollback held. The stock row is unchanged.' : 'Rollback did not restore the row.' }}</p>
        </div>
    @else
        <p>Seed products to run the rollback demo.</p>
    @endif
    <p class="text-sm">The real checkout is <a class="underline" href="{{ route('checkout.create') }}">Checkout</a>. PlaceOrder throws InsufficientStock inside the transaction, so a short-stock cart leaves no order and no stock change.</p>
</x-page>
