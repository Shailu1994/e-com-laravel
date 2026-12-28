<?php

namespace App\Http\Controllers;

use App\Domain\Identity\PermissionName;
use App\Domain\Shared\Money;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        /** @var User $user */
        $user = $request->user();

        $orders = Order::query()
            ->with('user:id,name,email')
            ->when(
                ! $user->hasPermission(PermissionName::OrdersViewAny),
                fn ($query) => $query->where('user_id', $user->id),
            )
            ->latest('id')
            ->paginate(15);

        return view('orders.index', [
            'orders' => $orders,
        ]);
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['items', 'events', 'user:id,name,email']);

        return view('orders.show', [
            'order' => $order,
            'subtotal' => new Money($order->subtotal),
            'shipping' => new Money($order->shipping),
            'total' => new Money($order->total),
        ]);
    }
}
