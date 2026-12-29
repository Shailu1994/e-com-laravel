<?php

namespace Database\Seeders;

use App\Domain\Identity\PermissionName;
use App\Domain\Identity\RoleName;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [];

        foreach (PermissionName::cases() as $permission) {
            $permissions[$permission->value] = Permission::query()->updateOrCreate(
                ['name' => $permission],
                ['label' => $permission->label()],
            );
        }

        $matrix = [
            RoleName::SuperAdmin->value => PermissionName::cases(),
            RoleName::Admin->value => PermissionName::cases(),
            RoleName::CatalogManager->value => [
                PermissionName::CatalogView,
                PermissionName::CatalogManage,
                PermissionName::OrdersViewAny,
                PermissionName::ArchitectureView,
            ],
            RoleName::SupportAgent->value => [
                PermissionName::CatalogView,
                PermissionName::OrdersViewAny,
                PermissionName::SupportOpen,
                PermissionName::SupportHandle,
                PermissionName::ArchitectureView,
            ],
            RoleName::Customer->value => [
                PermissionName::CatalogView,
                PermissionName::OrdersPlace,
                PermissionName::OrdersViewOwn,
                PermissionName::SupportOpen,
                PermissionName::ArchitectureView,
            ],
        ];

        foreach (RoleName::cases() as $roleName) {
            $role = Role::query()->updateOrCreate(
                ['name' => $roleName],
                ['label' => $roleName->label()],
            );

            $ids = array_map(
                fn (PermissionName $permission): int => $permissions[$permission->value]->id,
                $matrix[$roleName->value],
            );

            if ($role->wasRecentlyCreated) {
                $role->permissions()->sync($ids);
            }
        }
    }
}
