<?php

namespace App\Http\Controllers;

use App\Domain\Identity\PermissionName;
use App\Domain\Identity\RoleName;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminRoleController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('roles.manage') ?? false, 403);

        return view('admin.roles.index', [
            'roles' => Role::query()->with('permissions')->where('name', '!=', RoleName::SuperAdmin->value)->orderBy('id')->get(),
            'permissions' => Permission::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless($request->user()?->can('roles.manage') ?? false, 403);
        abort_if($role->name === RoleName::SuperAdmin, 403);

        $permissionNames = array_map(
            static fn (PermissionName $permission): string => $permission->value,
            PermissionName::cases(),
        );

        $data = $request->validate([
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in($permissionNames)],
        ]);

        $permissionIds = Permission::query()
            ->whereIn('name', $data['permissions'] ?? [])
            ->pluck('id')
            ->all();

        $role->permissions()->sync($permissionIds);

        return back()->with('status', "Permissions updated for {$role->label}.");
    }
}
