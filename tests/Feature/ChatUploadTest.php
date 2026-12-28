<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_can_upload_and_download_files_without_exposing_paths(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $member = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);
        $chat->users()->attach($member->id, ['role' => 'member']);

        $file = UploadedFile::fake()->image('shot.jpg', 20, 20);

        $response = $this->actingAs($owner)->post(route('chats.messages.store', $chat), [
            'body' => 'Screenshot',
            'attachment' => $file,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('message.attachments.0.original_name', 'shot.jpg')
            ->assertJsonPath('message.attachments.0.is_image', true);

        $payload = $response->json('message.attachments.0');
        $this->assertArrayNotHasKey('path', $payload);
        $this->assertArrayNotHasKey('disk', $payload);

        $attachment = MessageAttachment::query()->firstOrFail();
        $this->assertStringNotContainsString($attachment->path, (string) $response->getContent());
        Storage::disk('local')->assertExists($attachment->path);

        $this->actingAs($member)
            ->get(route('chats.attachments.show', [$chat, $attachment]))
            ->assertOk();
    }

    public function test_non_members_cannot_download_attachments(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);
        $message = Message::factory()->create([
            'chat_id' => $chat->id,
            'user_id' => $owner->id,
        ]);

        Storage::disk('local')->put('chats/secret.txt', 'private');

        $attachment = MessageAttachment::factory()->create([
            'message_id' => $message->id,
            'disk' => 'local',
            'path' => 'chats/secret.txt',
            'original_name' => 'secret.txt',
            'mime_type' => 'text/plain',
            'size' => 7,
        ]);

        $this->actingAs($stranger)
            ->get(route('chats.attachments.show', [$chat, $attachment]))
            ->assertForbidden();
    }

    public function test_oversized_and_invalid_types_are_rejected(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $chat = Chat::factory()->create(['created_by' => $owner->id]);

        $this->actingAs($owner)
            ->post(route('chats.messages.store', $chat), [
                'attachment' => UploadedFile::fake()->create('notes.exe', 20, 'application/x-msdownload'),
            ])
            ->assertSessionHasErrors('attachment');

        $this->actingAs($owner)
            ->post(route('chats.messages.store', $chat), [
                'attachment' => UploadedFile::fake()->create('huge.pdf', 6000, 'application/pdf'),
            ])
            ->assertSessionHasErrors('attachment');

        $this->assertDatabaseCount('message_attachments', 0);
    }

    public function test_attachment_from_another_chat_cannot_be_downloaded(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $first = Chat::factory()->create(['created_by' => $owner->id]);
        $second = Chat::factory()->create(['created_by' => $owner->id]);
        $message = Message::factory()->create([
            'chat_id' => $first->id,
            'user_id' => $owner->id,
        ]);

        Storage::disk('local')->put('chats/notes.txt', 'hello');

        $attachment = MessageAttachment::factory()->create([
            'message_id' => $message->id,
            'disk' => 'local',
            'path' => 'chats/notes.txt',
            'original_name' => 'notes.txt',
            'mime_type' => 'text/plain',
        ]);

        $this->actingAs($owner)
            ->get(route('chats.attachments.show', [$second, $attachment]))
            ->assertNotFound();
    }
}
