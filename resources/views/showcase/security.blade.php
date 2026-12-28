<x-page title="Security" intro="These controls are on for the signed-in session. Secrets stay in .env and are not rendered here.">
    <dl class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @foreach ($checks as $label => $value)
            <div class="grid gap-1 px-4 py-3 text-sm sm:grid-cols-2">
                <dt class="text-zinc-500">{{ $label }}</dt>
                <dd>{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
    <p class="text-sm text-zinc-500">Chat files are downloaded through an authorized controller. Storage paths are not public URLs. Passwords use the hashed cast. Registration assigns the customer role instead of trusting a role field from the form.</p>
</x-page>
