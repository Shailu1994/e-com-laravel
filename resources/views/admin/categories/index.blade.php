<x-page title="Category management" intro="Add, rename, and remove catalogue categories. Renaming a category updates its product listings in one transaction.">
    @if ($errors->any())
        <div class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('admin.categories.store') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        @csrf
        <label class="flex-1 text-sm">New category
            <input name="name" required maxlength="255" value="{{ old('name') }}" class="mt-1 block w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">
        </label>
        <button class="rounded-lg bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">Add category</button>
    </form>

    <div class="space-y-3">
        @foreach ($categories as $category)
            <article class="flex flex-wrap items-center gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="flex min-w-0 flex-1 items-end gap-3">
                    @csrf @method('PUT')
                    <label class="min-w-0 flex-1 text-sm">Category
                        <input name="name" required maxlength="255" value="{{ $category->name }}" class="mt-1 block w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">
                    </label>
                    <span class="pb-2 text-xs text-zinc-500">{{ $category->products_count }} products</span>
                    <button class="pb-2 text-sm underline">Save</button>
                </form>
                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                    @csrf @method('DELETE')
                    <button class="text-sm text-red-600 underline">Delete</button>
                </form>
            </article>
        @endforeach
    </div>
</x-page>
