<x-page :title="$product->exists ? 'Edit product' : 'Add product'" intro="Product data is validated before it enters the catalogue.">
    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="grid gap-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700 sm:grid-cols-2">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <label class="text-sm">Name
            <input name="name" required maxlength="255" value="{{ old('name', $product->name) }}" class="mt-1 block w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">
            @error('name')<span class="text-red-600">{{ $message }}</span>@enderror
        </label>
        <label class="text-sm">Category
            <select name="category" required class="mt-1 block w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">
                <option value="">Select category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(old('category', $product->category) === $category)>{{ $category }}</option>
                @endforeach
            </select>
            @error('category')<span class="text-red-600">{{ $message }}</span>@enderror
        </label>
        <label class="text-sm">Brand
            <input name="brand" required maxlength="255" value="{{ old('brand', $product->brand) }}" class="mt-1 block w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">
        </label>
        <label class="text-sm">Price (₹)
            <input name="price" type="number" min="0" required value="{{ old('price', $product->price) }}" class="mt-1 block w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">
        </label>
        <label class="text-sm">MRP (₹)
            <input name="mrp" type="number" min="0" required value="{{ old('mrp', $product->mrp) }}" class="mt-1 block w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">
        </label>
        <label class="text-sm">Stock
            <input name="stock" type="number" min="0" max="100000" required value="{{ old('stock', $product->stock ?? 0) }}" class="mt-1 block w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">
        </label>
        <label class="text-sm sm:col-span-2">Image URL (optional)
            <input name="image" maxlength="255" value="{{ old('image', $product->image) }}" class="mt-1 block w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">
        </label>
        <label class="text-sm sm:col-span-2">Description
            <textarea name="description" rows="4" maxlength="5000" class="mt-1 block w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">{{ old('description', $product->description) }}</textarea>
        </label>
        <div class="flex gap-3 sm:col-span-2">
            <button class="rounded-lg bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">Save product</button>
            <a href="{{ route('admin.products.index') }}" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm dark:border-zinc-600">Cancel</a>
        </div>
    </form>
</x-page>
