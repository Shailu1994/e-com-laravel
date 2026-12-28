<?php

namespace Database\Seeders;

use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;

class ChatSeeder extends Seeder
{
    /**
     * Seed a sample group chat.
     */
    public function run(): void
    {
        $owner = User::query()->where('email', 'test@example.com')->first()
            ?? User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $alice = User::query()->where('email', 'alice@example.com')->first()
            ?? User::factory()->create([
                'name' => 'Alice Chat',
                'email' => 'alice@example.com',
            ]);

        $bob = User::query()->where('email', 'bob@example.com')->first()
            ?? User::factory()->create([
                'name' => 'Bob Chat',
                'email' => 'bob@example.com',
            ]);

        $chat = Chat::query()->create([
            'name' => 'Product huddle',
            'created_by' => $owner->id,
        ]);

        $chat->users()->sync([
            $owner->id => ['role' => 'owner'],
            $alice->id => ['role' => 'member'],
            $bob->id => ['role' => 'member'],
        ]);

        Message::query()->create([
            'chat_id' => $chat->id,
            'user_id' => $owner->id,
            'body' => 'Welcome to the group chat.',
        ]);

        Message::query()->create([
            'chat_id' => $chat->id,
            'user_id' => $alice->id,
            'body' => 'Thanks — I will share the catalogue screenshots here.',
        ]);
    }
}
