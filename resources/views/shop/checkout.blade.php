<x-page title="Checkout" intro="Place order runs inside one database transaction. Stock locks, the order, line snapshots, and the inventory ledger commit together. If stock is short, the whole unit rolls back.">
    @if ($cart->items->isEmpty())
        <p>Nothing to check out. <a class="underline" href="{{ route('shop.index') }}">Add a product</a>.</p>
    @else
        <ul class="space-y-2 text-sm">
            @foreach ($cart->items as $item)
                <li>{{ $item->quantity }} × {{ $item->product->name }} — ₹{{ number_format($item->product->price * $item->quantity) }}</li>
            @endforeach
        </ul>
        <p>Shipping {{ $shipping->format() }}</p>
        <p class="text-lg font-semibold">Pay {{ $total->format() }}</p>
        <form method="POST" action="{{ route('checkout.store') }}">
            @csrf
            <button class="rounded-lg bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">Place order</button>
        </form>
        <p class="text-xs text-zinc-500">After commit, OrderPlaced queues confirmation and fulfillment. With QUEUE_CONNECTION=database those jobs wait until a worker runs. Use the Queues page to process one.</p>
    @endif
</x-page>
