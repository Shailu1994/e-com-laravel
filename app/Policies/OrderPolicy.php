<?php

namespace App\Policies;

use App\Domain\Identity\PermissionName;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionName::OrdersViewOwn)
            || $user->hasPermission(PermissionName::OrdersViewAny);
    }

    public function view(User $user, Order $order): bool
    {
        if ($user->hasPermission(PermissionName::OrdersViewAny)) {
            return true;
        }

        return $user->hasPermission(PermissionName::OrdersViewOwn)
            && $order->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionName::OrdersPlace);
    }
}
