<?php

namespace App\Policies;

use App\Models\Chat;
use App\Models\User;

class ChatPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Chat $chat): bool
    {
        return $chat->hasMember($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function invite(User $user, Chat $chat): bool
    {
        return $chat->hasMember($user);
    }

    public function sendMessage(User $user, Chat $chat): bool
    {
        return $chat->hasMember($user);
    }

    public function markAsRead(User $user, Chat $chat): bool
    {
        return $chat->hasMember($user);
    }

    public function type(User $user, Chat $chat): bool
    {
        return $chat->hasMember($user);
    }

    public function download(User $user, Chat $chat): bool
    {
        return $chat->hasMember($user);
    }
}
