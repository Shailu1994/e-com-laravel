<?php

namespace App\Events;

use App\Models\Chat;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class MessagesRead implements ShouldBroadcastNow
{
    public function __construct(
        public Chat $chat,
        public User $user,
        public ?int $lastReadMessageId,
    ) {
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chats.'.$this->chat->id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'messages.read';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'chat_id' => $this->chat->id,
            'user_id' => $this->user->id,
            'last_read_message_id' => $this->lastReadMessageId,
        ];
    }
}
