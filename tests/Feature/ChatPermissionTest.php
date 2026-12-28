<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Tests\TestCase;

class ChatPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_chats(): void
    {
        $this->get(route('chats.index'))->assertRedirect(route('login'));
        $this->getJson(route('chats.inbox'))->assertUnauthorized();
    }

    public function test_members_can_create_groups_and_invite_users(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $this->actingAs($owner)
            ->postJson(route('chats.store'), ['name' => 'Design'])
            ->assertCreated()
            ->assertJsonPath('chat.name', 'Design');

        $chat = Chat::query()->firstOrFail();

        $this->actingAs($owner)
            ->postJson(route('chats.members.store', $chat), ['email' => $invitee->email])
            ->assertCreated()
            ->assertJsonPath('member.id', $invitee->id);

        $this->actingAs($invitee)
            ->getJson(route('chats.show', $chat))
            ->assertOk()
            ->assertJsonPath('id', $chat->id);
    }

    public function test_non_members_cannot_view_send_or_invite(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);

        $this->actingAs($stranger)->getJson(route('chats.show', $chat))->assertForbidden();
        $this->actingAs($stranger)
            ->postJson(route('chats.messages.store', $chat), ['body' => 'hello'])
            ->assertForbidden();
        $this->actingAs($stranger)
            ->postJson(route('chats.members.store', $chat), ['email' => $owner->email])
            ->assertForbidden();
        $this->actingAs($stranger)
            ->getJson(route('chats.messages.index', $chat))
            ->assertForbidden();
    }

    public function test_unverified_users_are_blocked_from_chat_routes(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('chats.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_members_cannot_invite_unknown_emails(): void
    {
        $owner = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);

        $this->actingAs($owner)
            ->postJson(route('chats.members.store', $chat), ['email' => 'missing@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_non_members_cannot_authorize_the_private_channel(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb' => [
                'driver' => 'reverb',
                'key' => 'test-key',
                'secret' => 'test-secret',
                'app_id' => 'test-app',
                'options' => [
                    'host' => 'localhost',
                    'port' => 8080,
                    'scheme' => 'http',
                    'useTLS' => false,
                ],
            ],
        ]);
        Broadcast::purge('reverb');
        require base_path('routes/channels.php');

        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);

        $this->actingAs($stranger)
            ->post('/broadcasting/auth', [
                'channel_name' => 'private-chats.'.$chat->id,
                'socket_id' => '1.1',
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->post('/broadcasting/auth', [
                'channel_name' => 'private-chats.'.$chat->id,
                'socket_id' => '1.1',
            ])
            ->assertOk();
    }

    public function test_messages_are_hidden_from_non_members(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);
        Message::factory()->create([
            'chat_id' => $chat->id,
            'user_id' => $owner->id,
            'body' => 'secret',
        ]);

        $this->actingAs($stranger)
            ->getJson(route('chats.messages.index', $chat))
            ->assertForbidden();
    }
}
