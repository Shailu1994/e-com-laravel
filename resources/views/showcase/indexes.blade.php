<x-page title="Database indexes" intro="Catalogue filters use status, category, and price. Orders are indexed by customer and status. The chat inbox and message lookups have indexes in their access direction.">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <label class="text-sm">
            Category
            <select name="category" class="mt-1 block rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">
                <option value="">Any</option>
                @foreach ($categories as $name)
                    <option value="{{ $name }}" @selected($category === $name)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">
            Max price
            <input name="max" type="number" value="{{ $max }}" class="mt-1 block w-32 rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">
        </label>
        <button class="rounded-lg bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">Run indexed filter</button>
    </form>

    @foreach ($queries as $query)
        <p class="break-all font-mono text-xs">{{ $query['query'] }}</p>
    @endforeach

    <ul class="text-sm">
        @foreach ($products as $product)
            <li>{{ $product->category }} — {{ $product->name }} — ₹{{ number_format($product->price) }}</li>
        @endforeach
    </ul>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($tables as $table => $indexes)
            <div class="rounded-xl border border-zinc-200 p-4 text-sm dark:border-zinc-700">
                <h2 class="font-medium">{{ $table }}</h2>
                <ul class="mt-2 space-y-1 text-zinc-600 dark:text-zinc-300">
                    @foreach ($indexes as $index)
                        <li>{{ $index['name'] }} — {{ implode(', ', $index['columns']) }} @if (! empty($index['unique'])) (unique) @endif</li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
</x-page>
