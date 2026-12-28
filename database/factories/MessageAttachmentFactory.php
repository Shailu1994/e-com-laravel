<?php

namespace Database\Factories;

use App\Models\Message;
use App\Models\MessageAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageAttachment>
 */
class MessageAttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word().'.txt';

        return [
            'message_id' => Message::factory(),
            'disk' => 'local',
            'path' => 'chats/'.$name,
            'original_name' => $name,
            'mime_type' => 'text/plain',
            'size' => 12,
        ];
    }
}
