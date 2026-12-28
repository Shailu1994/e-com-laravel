<?php

namespace App\Http\Controllers;

use App\Http\Requests\InviteChatMemberRequest;
use App\Models\Chat;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;

class ChatMemberController extends Controller
{
    public function store(InviteChatMemberRequest $request, Chat $chat, ChatService $chats): JsonResponse
    {
        $member = $chats->invite($chat, (string) $request->validated('email'));

        $chat = $chat->fresh(['users']) ?? $chat;

        return response()->json([
            'member' => $member->only(['id', 'name', 'email']),
            'chat' => $chats->details($chat),
        ], 201);
    }
}
