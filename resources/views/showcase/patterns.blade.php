<x-page title="Design patterns" intro="Checkout does not know the shipping formula. It asks a ShippingMethod. Free-over-threshold decorates a flat rate, so a new rule is a new class.">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <label class="text-sm">
            Subtotal (₹)
            <input name="subtotal" type="number" min="0" value="{{ $subtotal }}" class="mt-1 block w-40 rounded-lg border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600">
        </label>
        <button class="rounded-lg bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">Quote</button>
    </form>
    <div class="rounded-xl border border-zinc-200 p-4 text-sm dark:border-zinc-700">
        <p>Strategy in use: {{ $method }}</p>
        <p class="mt-2 text-lg font-semibold">Shipping {{ $quote->format() }}</p>
        <p class="mt-2 text-zinc-500">Try 24999, then 50000. The threshold lives in FreeOverThresholdShipping, registered in AppServiceProvider.</p>
    </div>
    <ul class="list-disc space-y-1 pl-5 text-sm">
        <li>Strategy and decorator: shipping quotes.</li>
        <li>Repository: ProductRepository hides the Eloquent query.</li>
        <li>Action: PlaceOrder is the single checkout use case.</li>
        <li>Policy: ProductPolicy and OrderPolicy answer authorization.</li>
    </ul>
</x-page>
