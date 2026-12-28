<?php

namespace App\Policies;

use App\Domain\Identity\PermissionName;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionName::CatalogManage);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionName::CatalogView);
    }

    public function view(User $user, Product $product): bool
    {
        return $user->hasPermission(PermissionName::CatalogView) && $product->status === 'active';
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasPermission(PermissionName::CatalogManage);
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->hasPermission(PermissionName::CatalogDelete);
    }
}
