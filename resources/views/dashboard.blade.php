<x-layouts::app :title="__('Dashboard')">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">Dashboard</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Signed in as {{ auth()->user()->name }}. Demo accounts are listed in DEMO_USERS.md.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                'Active products' => $products,
                'Orders' => $orders,
                'Users' => $customers,
                'Queued jobs' => $queued,
            ] as $label => $value)
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-sm text-zinc-500">{{ $label }}</p>
                    <p class="mt-2 text-3xl font-semibold">{{ $value }}</p>
                </div>
            @endforeach
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <a href="{{ route('shop.index') }}" class="rounded-xl border border-zinc-200 p-4 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900">Open the catalogue</a>
            <a href="{{ route('support.index') }}" class="rounded-xl border border-zinc-200 p-4 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900">Customer and agent support</a>
            <a href="{{ route('chats.index') }}" class="rounded-xl border border-zinc-200 p-4 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900">Live chat</a>
            <a href="{{ route('profile.edit') }}" class="rounded-xl border border-zinc-200 p-4 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900">Profile settings</a>
            @can('catalog.manage')
                <a href="{{ route('admin.products.index') }}" class="rounded-xl border border-zinc-200 p-4 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900">Manage products</a>
                <a href="{{ route('admin.categories.index') }}" class="rounded-xl border border-zinc-200 p-4 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900">Manage categories</a>
            @endcan
            @can('users.manage')
                <a href="{{ route('admin.users.index') }}" class="rounded-xl border border-zinc-200 p-4 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900">Manage users</a>
            @endcan
            @can('roles.manage')
                <a href="{{ route('admin.roles.index') }}" class="rounded-xl border border-zinc-200 p-4 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900">Role access control</a>
            @endcan
        </div>
    </div>
</x-layouts::app>
