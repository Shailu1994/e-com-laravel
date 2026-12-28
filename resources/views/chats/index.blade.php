<x-layouts::app :title="__('Chat')">
    <div
        class="flex h-[calc(100vh-8rem)] min-h-[28rem] overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900"
        x-data="chatApp({
            userId: {{ auth()->id() }},
            csrf: @js(csrf_token()),
            inbox: @js($inbox),
            urls: {
                inbox: @js(route('chats.inbox')),
                store: @js(route('chats.store')),
                show: @js(url('/chats')),
            },
        })"
        x-init="boot()"
    >
        <aside class="flex w-full flex-col border-zinc-200 md:w-80 md:border-e dark:border-zinc-700" :class="activeChat ? 'hidden md:flex' : 'flex'">
            <div class="flex items-center justify-between gap-2 border-b border-zinc-200 p-4 dark:border-zinc-700">
                <h1 class="text-base font-semibold">{{ __('Chats') }}</h1>
                <button type="button" class="rounded-lg bg-zinc-900 px-3 py-1.5 text-sm text-white dark:bg-white dark:text-zinc-900" @click="creating = ! creating">
                    {{ __('New') }}
                </button>
            </div>

            <form x-show="creating" x-cloak class="space-y-2 border-b border-zinc-200 p-4 dark:border-zinc-700" @submit.prevent="createChat">
                <input x-model="newName" type="text" required maxlength="80" placeholder="{{ __('Group name') }}" class="w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-sm dark:border-zinc-600">
                <p x-show="createError" x-text="createError" class="text-xs text-red-600"></p>
                <button type="submit" class="w-full rounded-lg bg-zinc-900 px-3 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">{{ __('Create group') }}</button>
            </form>

            <ul class="flex-1 overflow-y-auto">
                <template x-for="chat in chats" :key="chat.id">
                    <li>
                        <button
                            type="button"
                            class="flex w-full items-start justify-between gap-3 px-4 py-3 text-left hover:bg-zinc-50 dark:hover:bg-zinc-800"
                            :class="activeChat?.id === chat.id && 'bg-zinc-100 dark:bg-zinc-800'"
                            @click="openChat(chat.id)"
                        >
                            <span>
                                <span class="block font-medium" x-text="chat.name"></span>
                                <span class="mt-0.5 block truncate text-xs text-zinc-500" x-text="chat.latest_message?.body || '{{ __('No messages yet') }}'"></span>
                            </span>
                            <span x-show="chat.unread_count > 0" class="rounded-full bg-zinc-900 px-2 py-0.5 text-xs text-white dark:bg-white dark:text-zinc-900" x-text="chat.unread_count"></span>
                        </button>
                    </li>
                </template>
            </ul>
        </aside>

        <section class="flex min-w-0 flex-1 flex-col" :class="activeChat ? 'flex' : 'hidden md:flex'">
            <template x-if="! activeChat">
                <div class="flex flex-1 items-center justify-center text-sm text-zinc-500">{{ __('Select or create a group chat.') }}</div>
            </template>

            <template x-if="activeChat">
                <div class="flex min-h-0 flex-1 flex-col">
                    <header class="flex items-center justify-between gap-3 border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="flex items-center gap-3">
                            <button type="button" class="md:hidden text-sm" @click="activeChat = null">{{ __('Back') }}</button>
                            <div>
                                <h2 class="font-semibold" x-text="activeChat.name"></h2>
                                <p class="text-xs text-zinc-500" x-text="(activeChat.members || []).map(m => m.name).join(', ')"></p>
                            </div>
                        </div>
                        <form class="flex gap-2" @submit.prevent="inviteMember">
                            <input x-model="inviteEmail" type="email" required placeholder="{{ __('Invite by email') }}" class="w-40 rounded-lg border border-zinc-300 bg-transparent px-2 py-1.5 text-sm md:w-56 dark:border-zinc-600">
                            <button type="submit" class="rounded-lg border border-zinc-300 px-3 py-1.5 text-sm dark:border-zinc-600">{{ __('Invite') }}</button>
                        </form>
                    </header>
                    <p x-show="inviteError" x-text="inviteError" class="px-4 pt-2 text-xs text-red-600"></p>

                    <div class="min-h-0 flex-1 overflow-y-auto px-4 py-3" x-ref="scroller">
                        <button x-show="hasMore" type="button" class="mb-3 w-full text-xs text-zinc-500" @click="loadOlder">{{ __('Load older messages') }}</button>
                        <template x-for="message in messages" :key="message.id">
                            <article class="mb-4 max-w-[80%]" :class="message.user_id === userId ? 'ms-auto text-right' : ''">
                                <p class="text-xs text-zinc-500">
                                    <span x-text="message.user?.name"></span>
                                    <span x-text="formatTime(message.created_at)"></span>
                                </p>
                                <p x-show="message.body" class="mt-1 rounded-2xl bg-zinc-100 px-3 py-2 text-sm dark:bg-zinc-800" :class="message.user_id === userId && 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'" x-text="message.body"></p>
                                <template x-for="file in message.attachments" :key="file.id">
                                    <div class="mt-2">
                                        <img x-show="file.is_image" :src="file.url" :alt="file.original_name" class="max-h-48 rounded-lg">
                                        <a x-show="! file.is_image" :href="file.url" class="text-sm underline" x-text="file.original_name"></a>
                                    </div>
                                </template>
                                <p x-show="message.user_id === userId" class="mt-1 text-[11px] text-zinc-400" x-text="readLabel(message)"></p>
                            </article>
                        </template>
                        <p x-show="typingLabel" class="text-xs text-zinc-500" x-text="typingLabel"></p>
                    </div>

                    <form class="flex items-end gap-2 border-t border-zinc-200 p-4 dark:border-zinc-700" @submit.prevent="sendMessage">
                        <input type="file" class="max-w-[9rem] text-xs" @change="file = $event.target.files[0]">
                        <textarea x-model="draft" rows="1" class="min-h-10 flex-1 rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-sm dark:border-zinc-600" placeholder="{{ __('Write a message') }}" @input="onTyping"></textarea>
                        <button type="submit" class="rounded-lg bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">{{ __('Send') }}</button>
                    </form>
                    <p x-show="sendError" x-text="sendError" class="px-4 pb-3 text-xs text-red-600"></p>
                </div>
            </template>
        </section>
    </div>
</x-layouts::app>
