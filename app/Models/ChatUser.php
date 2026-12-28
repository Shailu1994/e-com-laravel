<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $chat_id
 * @property int $user_id
 * @property string $role
 * @property int|null $last_read_message_id
 * @property Carbon|null $last_read_at
 */
class ChatUser extends Pivot
{
    public $incrementing = true;

    protected $table = 'chat_user';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_read_message_id' => 'integer',
            'last_read_at' => 'datetime',
        ];
    }
}
