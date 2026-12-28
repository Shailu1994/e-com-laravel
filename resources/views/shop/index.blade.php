<x-page title="Catalogue" intro="Products are loaded through a repository: selected columns, status filter, and a cached category list.">
    <form method="GET" action="{{ route('shop.index') }}" class="grid gap-3 rounded-xl border border-zinc-200 p-4 sm:grid-cols-4 dark:border-zinc-700">
        <input name="q" value="{{ $filters['q'] }}" placeholder="Search name or brand" class="rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-sm dark:border-zinc-600">
        <select name="category" class="rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-sm dark:border-zinc-600">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
            @endforeach
        </select>
        <input name="max" value="{{ $filters['max'] }}" placeholder="Max price" class="rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-sm dark:border-zinc-600">
        <button class="rounded-lg bg-zinc-900 px-3 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">Filter</button>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($products as $product)
            <a href="{{ route('shop.show', $product) }}" class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                <img src="{{ $product->image }}" alt="" class="h-40 w-full object-cover">
                <div class="space-y-1 p-4">
                    <p class="text-xs uppercase tracking-wide text-zinc-500">{{ $product->brand }} · {{ $product->category }}</p>
                    <h2 class="font-medium">{{ $product->name }}</h2>
                    <p class="text-sm">₹{{ number_format($product->price) }} · {{ $product->stock }} in stock</p>
                </div>
            </a>
        @endforeach
    </div>

    <div>{{ $products->links() }}</div>
</x-page>
