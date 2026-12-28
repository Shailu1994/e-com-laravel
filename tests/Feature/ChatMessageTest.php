<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Events\MessagesRead;
use App\Events\UserTyping;
use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ChatMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_can_send_messages_and_broadcast(): void
    {
        Event::fake([MessageSent::class]);

        $owner = User::factory()->create();
        $member = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);
        $chat->users()->attach($member->id, ['role' => 'member']);

        $this->actingAs($member)
            ->postJson(route('chats.messages.store', $chat), ['body' => 'Hello team'])
            ->assertCreated()
            ->assertJsonPath('message.body', 'Hello team')
            ->assertJsonMissingPath('message.path');

        $this->assertDatabaseHas('messages', [
            'chat_id' => $chat->id,
            'user_id' => $member->id,
            'body' => 'Hello team',
        ]);

        Event::assertDispatched(MessageSent::class);
    }

    public function test_message_history_is_paginated(): void
    {
        $owner = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);

        Message::factory()->count(25)->create([
            'chat_id' => $chat->id,
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->getJson(route('chats.messages.index', $chat))
            ->assertOk()
            ->assertJsonPath('per_page', 20)
            ->assertJsonPath('has_more', true)
            ->assertJsonCount(20, 'data');

        $this->actingAs($owner)
            ->getJson(route('chats.messages.index', ['chat' => $chat, 'page' => 2]))
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('has_more', false);
    }

    public function test_unread_counts_increase_then_clear_on_read(): void
    {
        Event::fake([MessagesRead::class, MessageSent::class]);

        $owner = User::factory()->create();
        $member = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);
        $chat->users()->attach($member->id, ['role' => 'member']);

        $this->actingAs($owner)
            ->postJson(route('chats.messages.store', $chat), ['body' => 'Ping']);

        $inbox = $this->actingAs($member)->getJson(route('chats.inbox'));
        $inbox->assertOk()->assertJsonPath('chats.0.unread_count', 1);

        $this->actingAs($member)
            ->postJson(route('chats.read.store', $chat))
            ->assertOk();

        Event::assertDispatched(MessagesRead::class);

        $this->actingAs($member)
            ->getJson(route('chats.inbox'))
            ->assertJsonPath('chats.0.unread_count', 0);
    }

    public function test_typing_is_broadcast_for_members_only(): void
    {
        Event::fake([UserTyping::class]);

        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);

        $this->actingAs($owner)
            ->postJson(route('chats.typing.store', $chat))
            ->assertOk();

        Event::assertDispatched(UserTyping::class);

        $this->actingAs($stranger)
            ->postJson(route('chats.typing.store', $chat))
            ->assertForbidden();
    }

    public function test_empty_messages_are_rejected(): void
    {
        $owner = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);

        $this->actingAs($owner)
            ->postJson(route('chats.messages.store', $chat), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');
    }
}
