<x-page title="Event driven checkout" intro="OrderPlaced implements ShouldDispatchAfterCommit, so listeners do not run if the transaction rolls back. QueueOrderPipeline records the hand-off and dispatches the job chain.">
    <div class="space-y-2">
        @forelse ($events as $event)
            <article class="rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-700">
                <p class="font-medium">{{ $event->type }} @if ($event->order) · {{ $event->order->number }} @endif</p>
                <p>{{ $event->message }}</p>
            </article>
        @empty
            <p class="text-sm">No domain events yet. Place an order to publish OrderPlaced.</p>
        @endforelse
    </div>
    <ul class="list-disc pl-5 text-sm">
        @foreach ($orders as $order)
            <li><a class="underline" href="{{ route('orders.show', $order) }}">{{ $order->number }}</a> — {{ $order->status->value }}</li>
        @endforeach
    </ul>
</x-page>
