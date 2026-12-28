<x-page title="PSR" intro="The project follows PSR-4 for autoloading and PSR-12 for style. Pint is the formatter used in composer test.">
    <div class="grid gap-3 text-sm">
        <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <h2 class="font-medium">PSR-1 and PSR-12</h2>
            <p class="mt-1 text-zinc-600 dark:text-zinc-300">Classes use StudlyCaps, methods use camelCase, and files declare a single class. Run <span class="font-mono">vendor/bin/pint</span> before review.</p>
        </article>
        <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <h2 class="font-medium">PSR-4</h2>
            <p class="mt-1 text-zinc-600 dark:text-zinc-300">App\ maps to app/. Domain code lives under App\Domain\Ordering, App\Domain\Catalog, App\Domain\Identity, and App\Domain\Support, so the folder matches the namespace.</p>
        </article>
        <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <h2 class="font-medium">PSR-3 shape, without a custom logger</h2>
            <p class="mt-1 text-zinc-600 dark:text-zinc-300">Order timeline rows are the audit log for checkout. Application logs stay on Laravel's logger, which speaks the PSR-3 interface.</p>
        </article>
    </div>
</x-page>
