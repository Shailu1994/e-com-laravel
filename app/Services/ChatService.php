<?php

namespace App\Services;

use App\Events\MessageSent;
use App\Events\MessagesRead;
use App\Events\UserTyping;
use App\Models\Chat;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChatService
{
    public function __construct(private ChatCache $cache)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function inbox(User $user): array
    {
        $ttl = (int) config('chat.cache_ttl_seconds', 300);

        /** @var list<array<string, mixed>> $inbox */
        $inbox = Cache::remember(
            $this->cache->inboxKey($user->id),
            $ttl,
            fn (): array => $this->buildInbox($user),
        );

        return $inbox;
    }

    /**
     * @param  list<int>  $memberIds
     */
    public function create(User $owner, string $name, array $memberIds = []): Chat
    {
        $memberIds = array_values(array_unique(array_map('intval', $memberIds)));
        $memberIds = array_values(array_filter($memberIds, fn (int $id): bool => $id !== $owner->id));

        $chat = DB::transaction(function () use ($owner, $name, $memberIds): Chat {
            $chat = Chat::query()->create([
                'name' => $name,
                'created_by' => $owner->id,
            ]);

            $sync = [$owner->id => ['role' => 'owner']];

            foreach ($memberIds as $memberId) {
                $sync[$memberId] = ['role' => 'member'];
            }

            $chat->users()->sync($sync);

            return $chat;
        });

        $this->cache->forgetForUsers([$owner->id, ...$memberIds]);

        return $chat->load('users:id,name,email');
    }

    public function invite(Chat $chat, string $email): User
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            throw ValidationException::withMessages([
                'email' => 'No user was found with that email address.',
            ]);
        }

        if ($chat->hasMember($user)) {
            throw ValidationException::withMessages([
                'email' => 'That user is already a member of this chat.',
            ]);
        }

        $chat->users()->attach($user->id, ['role' => 'member']);

        $this->cache->forgetForChat($chat->load('users'));
        $this->cache->forgetInbox($user);

        return $user;
    }

    /**
     * @return LengthAwarePaginator<int, Message>
     */
    public function paginatedMessages(Chat $chat): LengthAwarePaginator
    {
        $perPage = (int) config('chat.messages_per_page', 20);

        return Message::query()
            ->where('chat_id', $chat->id)
            ->with(['user:id,name', 'attachments'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function send(Chat $chat, User $user, ?string $body, ?UploadedFile $file): Message
    {
        $message = DB::transaction(function () use ($chat, $user, $body, $file): Message {
            $message = Message::query()->create([
                'chat_id' => $chat->id,
                'user_id' => $user->id,
                'body' => filled($body) ? $body : null,
            ]);

            if ($file !== null) {
                $this->storeAttachment($chat, $message, $file);
            }

            $chat->users()->updateExistingPivot($user->id, [
                'last_read_message_id' => $message->id,
                'last_read_at' => now(),
            ]);

            $chat->touch();

            return $message;
        });

        $message->load(['user:id,name', 'attachments']);

        $this->cache->forgetForChat($chat);

        broadcast(new MessageSent($message));

        return $message;
    }

    public function markRead(Chat $chat, User $user, ?int $messageId = null): int
    {
        $latestId = $messageId ?? Message::query()
            ->where('chat_id', $chat->id)
            ->max('id');

        $latestId = $latestId !== null ? (int) $latestId : null;

        $chat->users()->updateExistingPivot($user->id, [
            'last_read_message_id' => $latestId,
            'last_read_at' => now(),
        ]);

        $this->cache->forgetInbox($user);

        broadcast(new MessagesRead($chat, $user, $latestId));

        return (int) $latestId;
    }

    public function typing(Chat $chat, User $user): void
    {
        broadcast(new UserTyping($chat, $user))->toOthers();
    }

    /**
     * @return array<string, mixed>
     */
    public function details(Chat $chat): array
    {
        $chat->load(['users:id,name,email']);

        return [
            'id' => $chat->id,
            'name' => $chat->name,
            'members' => $chat->users->map(function (User $member): array {
                return [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'role' => (string) data_get($member, 'pivot.role', 'member'),
                    'last_read_message_id' => data_get($member, 'pivot.last_read_message_id'),
                ];
            })->values()->all(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildInbox(User $user): array
    {
        $chats = Chat::query()
            ->select('chats.*')
            ->join('chat_user', 'chat_user.chat_id', '=', 'chats.id')
            ->where('chat_user.user_id', $user->id)
            ->with(['users:id,name', 'latestMessage.user:id,name'])
            ->orderByDesc('chats.updated_at')
            ->get();

        $unread = $this->unreadCounts($user, $chats->pluck('id'));

        return array_values($chats->map(function (Chat $chat) use ($unread): array {
            $latest = $chat->latestMessage;

            return [
                'id' => $chat->id,
                'name' => $chat->name,
                'unread_count' => (int) ($unread[$chat->id] ?? 0),
                'members' => $chat->users->map(fn (User $member): array => [
                    'id' => $member->id,
                    'name' => $member->name,
                ])->values()->all(),
                'latest_message' => $latest === null ? null : [
                    'id' => $latest->id,
                    'body' => $latest->body,
                    'user_name' => $latest->user?->name,
                    'created_at' => $latest->created_at?->toIso8601String(),
                ],
            ];
        })->all());
    }

    /**
     * @param  Collection<int, int|string>  $chatIds
     * @return array<int, int>
     */
    private function unreadCounts(User $user, Collection $chatIds): array
    {
        if ($chatIds->isEmpty()) {
            return [];
        }

        return Message::query()
            ->selectRaw('messages.chat_id, COUNT(*) as unread_count')
            ->join('chat_user', function ($join) use ($user): void {
                $join->on('chat_user.chat_id', '=', 'messages.chat_id')
                    ->where('chat_user.user_id', '=', $user->id);
            })
            ->whereIn('messages.chat_id', $chatIds->all())
            ->where('messages.user_id', '!=', $user->id)
            ->where(function ($query): void {
                $query->whereNull('chat_user.last_read_message_id')
                    ->orWhereColumn('messages.id', '>', 'chat_user.last_read_message_id');
            })
            ->groupBy('messages.chat_id')
            ->pluck('unread_count', 'chat_id')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();
    }

    private function storeAttachment(Chat $chat, Message $message, UploadedFile $file): MessageAttachment
    {
        $disk = (string) config('chat.disk');
        $storedPath = $file->store('chats/'.$chat->id, $disk);

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'attachment' => 'The file could not be stored.',
            ]);
        }

        return MessageAttachment::query()->create([
            'message_id' => $message->id,
            'disk' => $disk,
            'path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => (string) $file->getMimeType(),
            'size' => $file->getSize(),
        ]);
    }
}
