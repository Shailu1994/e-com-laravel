<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatTypingController extends Controller
{
    public function store(Request $request, Chat $chat, ChatService $chats): JsonResponse
    {
        $this->authorize('type', $chat);

        /** @var User $user */
        $user = $request->user();

        $chats->typing($chat, $user);

        return response()->json(['ok' => true]);
    }
}
