<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChatRequest;
use App\Models\Chat;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request, ChatService $chats): View
    {
        $this->authorize('viewAny', Chat::class);

        /** @var User $user */
        $user = $request->user();

        return view('chats.index', [
            'inbox' => $chats->inbox($user),
        ]);
    }

    public function inbox(Request $request, ChatService $chats): JsonResponse
    {
        $this->authorize('viewAny', Chat::class);

        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'chats' => $chats->inbox($user),
        ]);
    }

    public function store(StoreChatRequest $request, ChatService $chats): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $chat = $chats->create(
            $user,
            (string) $request->validated('name'),
            array_values(array_map('intval', $request->validated('member_ids', []))),
        );

        return response()->json([
            'chat' => $chats->details($chat),
        ], 201);
    }

    public function show(Chat $chat, ChatService $chats): JsonResponse
    {
        $this->authorize('view', $chat);

        return response()->json($chats->details($chat));
    }
}
