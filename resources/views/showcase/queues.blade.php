<x-page title="Queues and jobs" intro="Checkout dispatches a chain: SendOrderConfirmation, then MarkOrderFulfilled. The database driver stores them in the jobs table until a worker runs. This page can run one worker pass when your role has queues.manage.">
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <p class="text-sm text-zinc-500">Pending jobs</p>
            <p class="text-3xl font-semibold">{{ $pending }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <p class="text-sm text-zinc-500">Failed jobs</p>
            <p class="text-3xl font-semibold">{{ $failed }}</p>
        </div>
    </div>

    @if ($canRun)
        <form method="POST" action="{{ route('showcase.queues.work') }}">
            @csrf
            <button class="rounded-lg bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">Process queued jobs</button>
        </form>
    @else
        <p class="text-sm text-zinc-500">This role cannot run the worker. Sign in as admin@example.com or superadmin@example.com.</p>
    @endif

    <div class="space-y-2">
        @forelse ($events as $event)
            <p class="text-sm"><span class="font-medium">{{ $event->type }}</span> — {{ $event->message }}</p>
        @empty
            <p class="text-sm text-zinc-500">Place an order to see the pipeline.</p>
        @endforelse
    </div>
</x-page>
