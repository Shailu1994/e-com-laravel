<x-page title="Product management" intro="Create products, update catalogue details, temporarily block listings, or permanently delete unused products.">
    @can('catalog.manage')
        <a href="{{ route('admin.products.create') }}" class="inline-flex rounded-lg bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">Add product</a>
    @endcan

    @if ($errors->any())
        <div class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-900">
                <tr>
                    <th class="p-3">Product</th><th class="p-3">Category</th><th class="p-3">Price</th><th class="p-3">Stock</th><th class="p-3">Status</th><th class="p-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="p-3"><span class="font-medium">{{ $product->name }}</span><br><span class="text-xs text-zinc-500">{{ $product->brand }}</span></td>
                        <td class="p-3">{{ $product->category }}</td>
                        <td class="p-3">₹{{ number_format($product->price) }}</td>
                        <td class="p-3">{{ $product->stock }}</td>
                        <td class="p-3">{{ ucfirst($product->status) }}</td>
                        <td class="p-3">
                            <div class="flex flex-wrap gap-2">
                                @can('update', $product)
                                    <a class="underline" href="{{ route('admin.products.edit', $product) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.products.status', $product) }}">
                                        @csrf @method('PATCH')
                                        <button class="underline">{{ $product->status === 'active' ? 'Block' : 'Unblock' }}</button>
                                    </form>
                                @endcan
                                @can('delete', $product)
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Permanently delete this product?')">
                                        @csrf @method('DELETE')
                                        <button class="text-red-600 underline">Delete</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
</x-page>
