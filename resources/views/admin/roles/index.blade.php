<x-page title="Role access control" intro="Adjust permissions for each role. Super admin permissions are fixed and remain available as the recovery account.">
    @if ($errors->any())
        <div class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="space-y-4">
        @foreach ($roles as $role)
            <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                @csrf @method('PUT')
                <h2 class="font-semibold">{{ $role->label }}</h2>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach ($permissions as $permission)
                        <label class="flex items-start gap-2 rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-700">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->name->value }}" @checked($role->permissions->contains('id', $permission->id))>
                            <span><span class="block font-medium">{{ $permission->label }}</span><span class="text-xs text-zinc-500">{{ $permission->name->value }}</span></span>
                        </label>
                    @endforeach
                </div>
                <button class="mt-4 rounded-lg bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">Save permissions</button>
            </form>
        @endforeach
    </div>
</x-page>
