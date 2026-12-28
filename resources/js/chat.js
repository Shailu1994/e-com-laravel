import { createEcho } from './echo';

window.chatApp = function chatApp(config) {
    return {
        userId: config.userId,
        csrf: config.csrf,
        chats: config.inbox ?? [],
        urls: config.urls,
        echo: null,
        channel: null,
        activeChat: null,
        messages: [],
        page: 1,
        hasMore: false,
        draft: '',
        file: null,
        creating: false,
        newName: '',
        createError: '',
        inviteEmail: '',
        inviteError: '',
        sendError: '',
        typingLabel: '',
        typingTimer: null,
        typingClear: null,

        boot() {
            this.echo = createEcho();
        },

        headers(json = true) {
            const headers = {
                Accept: 'application/json',
                'X-CSRF-TOKEN': this.csrf,
                'X-Requested-With': 'XMLHttpRequest',
            };

            if (json) {
                headers['Content-Type'] = 'application/json';
            }

            return headers;
        },

        async refreshInbox() {
            const response = await fetch(this.urls.inbox, { headers: this.headers() });
            const payload = await response.json();
            this.chats = payload.chats ?? [];
        },

        async createChat() {
            this.createError = '';
            const response = await fetch(this.urls.store, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({ name: this.newName }),
            });
            const payload = await response.json();

            if (!response.ok) {
                this.createError = payload.message ?? 'Could not create the chat.';
                return;
            }

            this.newName = '';
            this.creating = false;
            await this.refreshInbox();
            await this.openChat(payload.chat.id);
        },

        async openChat(id) {
            const response = await fetch(`${this.urls.show}/${id}`, { headers: this.headers() });

            if (!response.ok) {
                return;
            }

            this.activeChat = await response.json();
            this.messages = [];
            this.page = 1;
            await this.loadMessages(true);
            await this.markRead();
            this.subscribe(id);
            this.scrollToBottom();
        },

        async loadMessages(reset = false) {
            const response = await fetch(`${this.urls.show}/${this.activeChat.id}/messages?page=${this.page}`, {
                headers: this.headers(),
            });
            const payload = await response.json();
            const pageMessages = (payload.data ?? []).slice().reverse();

            this.messages = reset ? pageMessages : [...pageMessages, ...this.messages];
            this.hasMore = Boolean(payload.has_more);
        },

        async loadOlder() {
            this.page += 1;
            await this.loadMessages(false);
        },

        subscribe(chatId) {
            if (!this.echo) {
                return;
            }

            if (this.channel) {
                this.echo.leave(`chats.${this.channel}`);
            }

            this.channel = chatId;
            const channel = this.echo.private(`chats.${chatId}`);

            channel.listen('.message.sent', (event) => {
                if (event.message.user_id !== this.userId) {
                    this.messages.push(event.message);
                    this.markRead(event.message.id);
                    this.scrollToBottom();
                }

                this.refreshInbox();
            });

            channel.listen('.user.typing', (event) => {
                if (event.user.id === this.userId) {
                    return;
                }

                this.typingLabel = `${event.user.name} is typing…`;
                clearTimeout(this.typingClear);
                this.typingClear = setTimeout(() => {
                    this.typingLabel = '';
                }, 2500);
            });

            channel.listen('.messages.read', (event) => {
                if (!this.activeChat?.members) {
                    return;
                }

                this.activeChat.members = this.activeChat.members.map((member) => (
                    member.id === event.user_id
                        ? { ...member, last_read_message_id: event.last_read_message_id }
                        : member
                ));
            });
        },

        async sendMessage() {
            this.sendError = '';

            if (!this.draft.trim() && !this.file) {
                return;
            }

            const data = new FormData();

            if (this.draft.trim()) {
                data.append('body', this.draft.trim());
            }

            if (this.file) {
                data.append('attachment', this.file);
            }

            const response = await fetch(`${this.urls.show}/${this.activeChat.id}/messages`, {
                method: 'POST',
                headers: this.headers(false),
                body: data,
            });
            const payload = await response.json();

            if (!response.ok) {
                this.sendError = payload.message ?? Object.values(payload.errors ?? {}).flat()[0] ?? 'Could not send.';
                return;
            }

            this.messages.push(payload.message);
            this.draft = '';
            this.file = null;
            await this.refreshInbox();
            this.scrollToBottom();
        },

        async inviteMember() {
            this.inviteError = '';
            const response = await fetch(`${this.urls.show}/${this.activeChat.id}/members`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({ email: this.inviteEmail }),
            });
            const payload = await response.json();

            if (!response.ok) {
                this.inviteError = payload.message ?? Object.values(payload.errors ?? {}).flat()[0] ?? 'Could not invite.';
                return;
            }

            this.inviteEmail = '';
            this.activeChat = payload.chat;
            await this.refreshInbox();
        },

        async markRead(messageId = null) {
            await fetch(`${this.urls.show}/${this.activeChat.id}/read`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({ message_id: messageId }),
            });
            await this.refreshInbox();
        },

        onTyping() {
            clearTimeout(this.typingTimer);
            this.typingTimer = setTimeout(() => {
                fetch(`${this.urls.show}/${this.activeChat.id}/typing`, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({}),
                });
            }, 400);
        },

        readLabel(message) {
            if (!this.activeChat?.members || message.user_id !== this.userId) {
                return '';
            }

            const readers = this.activeChat.members.filter((member) => (
                member.id !== this.userId && member.last_read_message_id >= message.id
            ));

            if (readers.length === 0) {
                return 'Sent';
            }

            return `Read by ${readers.map((member) => member.name).join(', ')}`;
        },

        formatTime(value) {
            if (!value) {
                return '';
            }

            return new Date(value).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        },

        scrollToBottom() {
            this.$nextTick(() => {
                const scroller = this.$refs.scroller;

                if (scroller) {
                    scroller.scrollTop = scroller.scrollHeight;
                }
            });
        },
    };
};
