<x-page title="Cart" intro="{{ $shippingName }}. Free shipping is a decorator around the flat ₹99 rate once the subtotal reaches ₹50,000.">
    <div class="space-y-3">
        @forelse ($cart->items as $item)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div>
                    <p class="font-medium">{{ $item->product->name }}</p>
                    <p class="text-sm text-zinc-500">₹{{ number_format($item->product->price) }} each · {{ $item->product->stock }} available</p>
                </div>
                <form method="POST" action="{{ route('cart.update', $item) }}" class="flex items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <input name="quantity" type="number" min="0" max="5" value="{{ $item->quantity }}" class="w-20 rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-sm dark:border-zinc-600">
                    <button class="text-sm underline">Update</button>
                </form>
                <form method="POST" action="{{ route('cart.destroy', $item) }}">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm text-red-600">Remove</button>
                </form>
            </div>
        @empty
            <p>Your cart is empty. <a class="underline" href="{{ route('shop.index') }}">Browse the catalogue</a>.</p>
        @endforelse
    </div>

    @if ($cart->items->isNotEmpty())
        <div class="space-y-1 text-sm">
            <p>Subtotal ₹{{ number_format($cart->subtotal()) }}</p>
            <p>Shipping {{ $shipping->format() }}</p>
            <p class="text-lg font-semibold">Total {{ $total->format() }}</p>
        </div>
        <a href="{{ route('checkout.create') }}" class="inline-flex w-fit rounded-lg bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">Checkout</a>
    @endif
</x-page>
