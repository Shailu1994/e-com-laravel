<?php

namespace App\Domain\Support\Actions;

use App\Domain\Identity\RoleName;
use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use App\Services\ChatCache;
use Illuminate\Support\Facades\DB;

/**
 * Opens the existing group-chat as a customer/agent support thread.
 */
final class OpenSupportConversation
{
    public function __construct(private readonly ChatCache $cache)
    {
    }

    public function handle(User $customer): Chat
    {
        $chat = DB::transaction(function () use ($customer): Chat {
            $chat = Chat::query()->firstOrCreate(
                [
                    'purpose' => 'support',
                    'created_by' => $customer->id,
                ],
                [
                    'name' => 'Support for '.$customer->name,
                ],
            );

            $members = [
                $customer->id => ['role' => 'owner'],
            ];

            $agents = User::query()
                ->whereHas('roles', fn ($query) => $query->where('name', RoleName::SupportAgent->value))
                ->pluck('id');

            foreach ($agents as $agentId) {
                $members[(int) $agentId] = ['role' => 'member'];
            }

            $chat->users()->syncWithoutDetaching($members);

            if (! $chat->messages()->exists()) {
                Message::query()->create([
                    'chat_id' => $chat->id,
                    'user_id' => $customer->id,
                    'body' => 'Hi, I need help with an order.',
                ]);
            }

            return $chat;
        });

        $this->cache->forgetForChat($chat);

        return $chat;
    }
}
