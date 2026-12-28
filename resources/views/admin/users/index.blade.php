<x-page title="User management" intro="Assign a role or block an account. Blocking revokes Sanctum tokens and prevents new authenticated requests.">
    @if ($errors->any())
        <div class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <form method="GET" class="flex gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="Search name or email" class="min-w-0 flex-1 rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-sm dark:border-zinc-600">
        <button class="rounded-lg border border-zinc-300 px-4 py-2 text-sm dark:border-zinc-600">Search</button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-900">
                <tr><th class="p-3">User</th><th class="p-3">Role</th><th class="p-3">Status</th><th class="p-3">Actions</th></tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="p-3"><span class="font-medium">{{ $user->name }}</span><br><span class="text-xs text-zinc-500">{{ $user->email }}</span></td>
                        <td class="p-3">{{ $user->roles->pluck('label')->join(', ') ?: 'No role' }}</td>
                        <td class="p-3">{{ $user->blocked_at ? 'Blocked' : 'Active' }}</td>
                        <td class="p-3">
                            <div class="flex flex-wrap items-center gap-3">
                                @if (! auth()->user()->is($user) && (! $user->hasRole(\App\Domain\Identity\RoleName::SuperAdmin) || auth()->user()->hasRole(\App\Domain\Identity\RoleName::SuperAdmin)))
                                    <form method="POST" action="{{ route('admin.users.role', $user) }}" class="flex gap-2">
                                        @csrf @method('PUT')
                                        <select name="role_id" required class="rounded-lg border border-zinc-300 bg-transparent px-2 py-1 text-xs dark:border-zinc-600">
                                            @foreach ($roles as $role)
                                                <option value="{{ $role->id }}" @selected($user->roles->contains('id', $role->id))>{{ $role->label }}</option>
                                            @endforeach
                                        </select>
                                        <button class="text-xs underline">Save role</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                        @csrf @method('PATCH')
                                        <button class="text-xs {{ $user->blocked_at ? 'text-emerald-600' : 'text-red-600' }} underline">{{ $user->blocked_at ? 'Unblock' : 'Block' }}</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</x-page>
