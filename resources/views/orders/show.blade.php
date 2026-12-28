<x-page :title="$order->number" :intro="'Status: '.$order->status->label().' · '.$order->user->name">
    <div class="grid gap-6 md:grid-cols-2">
        <div class="space-y-2">
            <h2 class="font-medium">Lines</h2>
            @foreach ($order->items as $item)
                <p class="text-sm">{{ $item->quantity }} × {{ $item->name }} — ₹{{ number_format($item->line_total) }}</p>
            @endforeach
            <p class="pt-2 text-sm">Subtotal {{ $subtotal->format() }}</p>
            <p class="text-sm">Shipping {{ $shipping->format() }}</p>
            <p class="font-semibold">Total {{ $total->format() }}</p>
        </div>
        <div class="space-y-3">
            <h2 class="font-medium">Event timeline</h2>
            @foreach ($order->events as $event)
                <div class="rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-700">
                    <p class="font-medium">{{ $event->type }}</p>
                    <p class="text-zinc-500">{{ $event->occurred_at?->format('d M Y H:i:s') }}</p>
                    <p class="mt-1">{{ $event->message }}</p>
                </div>
            @endforeach
            <a class="inline-block text-sm underline" href="{{ route('showcase.queues') }}">Process the queue</a>
        </div>
    </div>
</x-page>
