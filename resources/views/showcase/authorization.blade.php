<x-page title="Policies and gates" intro="Gates answer permission names. Policies answer questions about a model: can this user update this product, or view this order. You are signed in as {{ $user->email }} ({{ implode(', ', $roles) }}).">
    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-3 font-medium">Gate</th>
                    <th class="px-4 py-3 font-medium">Result</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($checks as $ability => $response)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="px-4 py-3 font-mono text-xs">{{ $ability }}</td>
                        <td class="px-4 py-3">{{ $response->allowed() ? 'Allowed' : 'Denied' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="grid gap-3 text-sm md:grid-cols-2">
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <p class="font-medium">ProductPolicy::update</p>
            <p class="mt-1">{{ $product ? $product->name : 'No product' }} — {{ $productAllowed ? 'Allowed' : 'Denied' }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <p class="font-medium">OrderPolicy::view</p>
            <p class="mt-1">{{ $order ? $order->number : 'No order yet' }} — {{ $order ? ($orderAllowed ? 'Allowed' : 'Denied') : 'Place an order first' }}</p>
        </div>
    </div>
    <p class="text-sm text-zinc-500">Sign in as catalog@example.com and the product update flips to allowed. Sign in as customer@example.com and catalog.manage stays denied. ChatPolicy still limits each live room to its members.</p>
</x-page>
