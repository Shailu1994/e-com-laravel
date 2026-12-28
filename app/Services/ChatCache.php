<?php

namespace App\Services;

use App\Models\Chat;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class ChatCache
{
    public function inboxKey(int $userId): string
    {
        return "chats.inbox.{$userId}";
    }

    public function forgetInbox(User $user): void
    {
        Cache::forget($this->inboxKey($user->id));
    }

    public function forgetForChat(Chat $chat): void
    {
        $chat->users()
            ->pluck('users.id')
            ->each(fn (mixed $userId): bool => Cache::forget($this->inboxKey((int) $userId)));
    }

    /**
     * @param  iterable<int|string>  $userIds
     */
    public function forgetForUsers(iterable $userIds): void
    {
        foreach ($userIds as $userId) {
            Cache::forget($this->inboxKey((int) $userId));
        }
    }
}
