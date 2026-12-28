<?php

namespace App\Http\Controllers;

use App\Domain\Identity\PermissionName;
use App\Domain\Support\Actions\OpenSupportConversation;
use App\Models\Chat;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportDeskController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $user->hasPermission(PermissionName::SupportOpen) || $user->hasPermission(PermissionName::SupportHandle),
            403,
        );

        $chats = Chat::query()
            ->where('purpose', 'support')
            ->with(['users:id,name,email', 'latestMessage'])
            ->when(
                ! $user->hasPermission(PermissionName::SupportHandle),
                fn ($query) => $query->where('created_by', $user->id),
            )
            ->latest('id')
            ->get();

        return view('support.index', [
            'chats' => $chats,
            'canHandle' => $user->hasPermission(PermissionName::SupportHandle),
        ]);
    }

    public function store(Request $request, OpenSupportConversation $support): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->hasPermission(PermissionName::SupportOpen), 403);

        $support->handle($user);

        return redirect()
            ->route('chats.index')
            ->with('status', 'Support chat is open. You and the agent share this thread.');
    }
}
