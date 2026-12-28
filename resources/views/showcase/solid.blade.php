<x-page title="SOLID" intro="Each letter is a class you can open. The shop behaviour does not depend on a single god service.">
    <div class="grid gap-3">
        @foreach ([
            'S — Single responsibility' => 'PlaceOrder only commits an order. CartService only edits the cart. SendOrderConfirmation only moves a placed order to processing.',
            'O — Open/closed' => 'FreeOverThresholdShipping wraps FlatRateShipping. A weekend rate would be another ShippingMethod, not an edit to checkout.',
            'L — Liskov substitution' => 'Any ShippingMethod can be bound in the container. Checkout calls quote() and does not care which class answers.',
            'I — Interface segregation' => 'ProductRepository exposes search, categories, and find. It does not include checkout or chat.',
            'D — Dependency inversion' => 'PlaceOrder and CartService type-hint ShippingMethod. AppServiceProvider binds the concrete decorator.',
        ] as $title => $body)
            <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <h2 class="font-medium">{{ $title }}</h2>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $body }}</p>
            </article>
        @endforeach
    </div>
</x-page>
