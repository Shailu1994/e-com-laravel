<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\MessageAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ChatAttachmentController extends Controller
{
    public function show(Request $request, Chat $chat, MessageAttachment $attachment): StreamedResponse
    {
        $this->authorize('download', $chat);

        $attachment->loadMissing('message');

        if ($attachment->message === null || $attachment->message->chat_id !== $chat->id) {
            throw new NotFoundHttpException();
        }

        $disk = Storage::disk($attachment->disk);

        if (! $disk->exists($attachment->path)) {
            throw new NotFoundHttpException();
        }

        return $disk->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
        ]);
    }
}
