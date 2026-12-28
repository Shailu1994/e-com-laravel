<x-page title="Role based access" intro="Five roles. Super admin also passes Gate::before, so a missing permission row cannot lock that account out. New registrations receive Customer only.">
    <div class="space-y-4">
        @foreach ($roles as $role)
            <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <h2 class="font-medium">{{ $role->label }}</h2>
                <p class="mt-1 text-sm text-zinc-500">{{ $role->users->pluck('email')->join(', ') ?: 'No users' }}</p>
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($role->permissions as $permission)
                        <li class="rounded-full border border-zinc-300 px-2 py-1 text-xs dark:border-zinc-600">{{ $permission->name->value }}</li>
                    @endforeach
                </ul>
            </article>
        @endforeach
    </div>
    <p class="text-sm text-zinc-500">Passwords and the full list are in DEMO_USERS.md. Every demo password is password.</p>
</x-page>
