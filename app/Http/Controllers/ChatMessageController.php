<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChatMessageRequest;
use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class ChatMessageController extends Controller
{
    public function index(Request $request, Chat $chat, ChatService $chats): JsonResponse
    {
        $this->authorize('view', $chat);

        $page = $chats->paginatedMessages($chat);

        return response()->json([
            'data' => collect($page->items())->map(
                fn (Message $message): array => $message->toChatPayload(),
            )->values()->all(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'has_more' => $page->hasMorePages(),
        ]);
    }

    public function store(StoreChatMessageRequest $request, Chat $chat, ChatService $chats): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $file = $request->file('attachment');
        $attachment = $file instanceof UploadedFile ? $file : null;

        $message = $chats->send(
            $chat,
            $user,
            $request->validated('body'),
            $attachment,
        );

        return response()->json([
            'message' => $message->toChatPayload(),
        ], 201);
    }
}
