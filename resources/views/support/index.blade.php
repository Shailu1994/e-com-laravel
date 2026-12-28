<x-page title="Support" intro="This uses the live chat that is already in the app. A customer opens a thread and every support agent is added as a member, so both sides talk in the same realtime room.">
    @can('support.open')
        <form method="POST" action="{{ route('support.store') }}">
            @csrf
            <button class="rounded-lg bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">
                {{ $canHandle ? 'Open a support thread as this user' : 'Talk to an agent' }}
            </button>
        </form>
    @endcan

    <div class="space-y-3">
        @forelse ($chats as $chat)
            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <p class="font-medium">{{ $chat->name }}</p>
                <p class="text-sm text-zinc-500">{{ $chat->users->pluck('name')->join(', ') }}</p>
                <p class="mt-2 text-sm">{{ $chat->latestMessage?->body }}</p>
                <a class="mt-2 inline-block text-sm underline" href="{{ route('chats.index') }}">Open live chat</a>
            </div>
        @empty
            <p class="text-sm text-zinc-500">No support threads yet.</p>
        @endforelse
    </div>
</x-page>
