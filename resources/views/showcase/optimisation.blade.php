<x-page title="Optimised queries" intro="The catalogue selects only the columns the grid needs, filters on indexed status, and caches the category list for five minutes. This request logged the queries below.">
    <div class="rounded-xl border border-zinc-200 p-4 text-sm dark:border-zinc-700">
        <p class="font-medium">{{ count($queries) }} {{ Str::plural('query', count($queries)) }} for {{ $products->count() }} products</p>
        <ul class="mt-3 space-y-2 font-mono text-xs">
            @foreach ($queries as $query)
                <li class="break-all">{{ $query['query'] }}</li>
            @endforeach
        </ul>
    </div>
    <ul class="space-y-1 text-sm">
        @foreach ($products as $product)
            <li>{{ $product->name }} — ₹{{ number_format($product->price) }}</li>
        @endforeach
    </ul>
    <p class="text-sm text-zinc-500">Order lines use eager loading (`items` and `events` on the order page) so a page of history does not query once per row.</p>
</x-page>
