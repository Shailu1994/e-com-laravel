<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\User;
use App\Services\ChatCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ChatCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_is_cached_and_invalidated_when_a_chat_is_created(): void
    {
        $user = User::factory()->create();
        $cache = app(ChatCache::class);

        $this->actingAs($user)->getJson(route('chats.inbox'))->assertOk();
        $this->assertTrue(Cache::has($cache->inboxKey($user->id)));

        $this->actingAs($user)
            ->postJson(route('chats.store'), ['name' => 'Ops'])
            ->assertCreated();

        $this->assertFalse(Cache::has($cache->inboxKey($user->id)));

        $this->actingAs($user)
            ->getJson(route('chats.inbox'))
            ->assertJsonPath('chats.0.name', 'Ops');
    }

    public function test_inbox_cache_is_invalidated_for_members_when_a_message_arrives(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);
        $chat->users()->attach($member->id, ['role' => 'member']);
        $cache = app(ChatCache::class);

        $this->actingAs($owner)->getJson(route('chats.inbox'));
        $this->actingAs($member)->getJson(route('chats.inbox'));

        $this->assertTrue(Cache::has($cache->inboxKey($owner->id)));
        $this->assertTrue(Cache::has($cache->inboxKey($member->id)));

        $this->actingAs($owner)
            ->postJson(route('chats.messages.store', $chat), ['body' => 'New ping']);

        $this->assertFalse(Cache::has($cache->inboxKey($owner->id)));
        $this->assertFalse(Cache::has($cache->inboxKey($member->id)));

        $this->actingAs($member)
            ->getJson(route('chats.inbox'))
            ->assertJsonPath('chats.0.unread_count', 1)
            ->assertJsonPath('chats.0.latest_message.body', 'New ping');
    }

    public function test_invite_invalidates_invitee_inbox_cache(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);
        $cache = app(ChatCache::class);

        $this->actingAs($invitee)->getJson(route('chats.inbox'))->assertJsonCount(0, 'chats');
        $this->assertTrue(Cache::has($cache->inboxKey($invitee->id)));

        $this->actingAs($owner)
            ->postJson(route('chats.members.store', $chat), ['email' => $invitee->email])
            ->assertCreated();

        $this->assertFalse(Cache::has($cache->inboxKey($invitee->id)));

        $this->actingAs($invitee)
            ->getJson(route('chats.inbox'))
            ->assertJsonCount(1, 'chats');
    }
}
