<x-page title="Domain boundaries" intro="Three bounded contexts. Each one owns its language and does not reach into another context's tables except through an application action.">
    <div class="grid gap-3">
        <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <h2 class="font-medium">Catalog</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">ProductRepository and EloquentProductRepository. The shop grid is the application surface. Stock edits go through ProductPolicy.</p>
            <a class="mt-2 inline-block text-sm underline" href="{{ route('shop.index') }}">Open the catalogue</a>
        </article>
        <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <h2 class="font-medium">Ordering</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">PlaceOrder, Money, ShippingMethod, OrderPlaced. Prices are integers. The order stores a snapshot of the name and unit price so a later catalogue edit does not rewrite history.</p>
            <a class="mt-2 inline-block text-sm underline" href="{{ route('orders.index') }}">Open orders</a>
        </article>
        <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <h2 class="font-medium">Support</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">OpenSupportConversation creates a chat with purpose support and adds the customer plus every support agent. Messaging stays in the existing chat module.</p>
            <a class="mt-2 inline-block text-sm underline" href="{{ route('support.index') }}">Open support</a>
        </article>
        <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <h2 class="font-medium">Identity</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">RoleName and PermissionName are the ubiquitous language for access. The database stores the same values, and gates read them.</p>
            <a class="mt-2 inline-block text-sm underline" href="{{ route('showcase.rbac') }}">Open RBAC</a>
        </article>
    </div>
</x-page>
