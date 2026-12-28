<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatReadController extends Controller
{
    public function store(Request $request, Chat $chat, ChatService $chats): JsonResponse
    {
        $this->authorize('markAsRead', $chat);

        $validated = $request->validate([
            'message_id' => ['nullable', 'integer', 'exists:messages,id'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $lastRead = $chats->markRead(
            $chat,
            $user,
            isset($validated['message_id']) ? (int) $validated['message_id'] : null,
        );

        return response()->json([
            'last_read_message_id' => $lastRead,
        ]);
    }
}
