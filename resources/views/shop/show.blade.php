<x-page :title="$product->name" :intro="$product->description">
    <div class="grid gap-6 md:grid-cols-2">
        <img src="{{ $product->image }}" alt="" class="w-full rounded-xl object-cover">
        <div class="space-y-4">
            <p class="text-sm text-zinc-500">{{ $product->brand }} · {{ $product->category }} · {{ $product->badge }}</p>
            <p class="text-3xl font-semibold">₹{{ number_format($product->price) }}</p>
            <p class="text-sm text-zinc-500 line-through">₹{{ number_format($product->mrp) }}</p>
            <p>{{ $product->stock }} in stock. {{ $product->delivery }}</p>
            <ul class="list-disc space-y-1 pl-5 text-sm">
                @foreach ($product->highlights as $highlight)
                    <li>{{ $highlight }}</li>
                @endforeach
            </ul>

            @can('create', App\Models\Order::class)
                <form method="POST" action="{{ route('cart.store') }}" class="flex items-center gap-2">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input name="quantity" type="number" min="1" max="5" value="1" class="w-20 rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-sm dark:border-zinc-600">
                    <button class="rounded-lg bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">Add to cart</button>
                </form>
            @endcan

            @can('update', $product)
                <form method="POST" action="{{ route('shop.stock', $product) }}" class="space-y-2 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    @csrf
                    @method('PATCH')
                    <p class="text-sm font-medium">Catalog manager stock update</p>
                    <p class="text-xs text-zinc-500">ProductPolicy::update allows this only for catalog.manage. Other roles never see the form.</p>
                    <input name="stock" type="number" min="0" value="{{ $product->stock }}" class="w-28 rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-sm dark:border-zinc-600">
                    <button class="rounded-lg border border-zinc-300 px-3 py-2 text-sm dark:border-zinc-600">Save stock</button>
                </form>
            @endcan
        </div>
    </div>
</x-page>
