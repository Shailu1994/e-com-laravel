<?php

namespace App\Http\Controllers;

use App\Domain\Identity\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('users.manage') ?? false, 403);

        return view('admin.users.index', [
            'users' => User::query()
                ->with('roles')
                ->when($request->string('q')->isNotEmpty(), function ($query) use ($request): void {
                    $term = '%'.$request->string('q')->toString().'%';
                    $query->where(fn ($users) => $users->where('name', 'like', $term)->orWhere('email', 'like', $term));
                })
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
            'roles' => Role::query()->where('name', '!=', RoleName::SuperAdmin->value)->orderBy('id')->get(),
        ]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()?->can('users.manage') ?? false, 403);
        abort_if($request->user()->is($user), 422, 'You cannot change your own role.');

        $data = $request->validate([
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
        ]);

        $role = Role::query()->whereKey($data['role_id'])->firstOrFail();

        abort_if(
            $role->name === RoleName::SuperAdmin && ! $request->user()->hasRole(RoleName::SuperAdmin),
            403,
        );
        abort_if(
            $user->hasRole(RoleName::SuperAdmin) && ! $request->user()->hasRole(RoleName::SuperAdmin),
            403,
        );

        $user->roles()->sync([$role->id]);

        return back()->with('status', "Role updated for {$user->name}.");
    }

    public function toggleBlocked(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()?->can('users.manage') ?? false, 403);
        abort_if($request->user()->is($user), 422, 'You cannot block your own account.');
        abort_if(
            $user->hasRole(RoleName::SuperAdmin) && ! $request->user()->hasRole(RoleName::SuperAdmin),
            403,
        );

        $user->blocked_at = $user->blocked_at === null ? Carbon::instance(now()) : null;
        $user->save();
        $user->tokens()->delete();

        return back()->with('status', $user->blocked_at === null ? 'User unblocked.' : 'User blocked.');
    }
}
