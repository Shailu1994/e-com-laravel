<?php

namespace App\Domain\Ordering\Jobs;

use App\Domain\Ordering\OrderStatus;
use App\Models\Order;
use App\Models\OrderEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class MarkOrderFulfilled implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $orderId)
    {
    }

    public function handle(): void
    {
        $order = Order::query()->find($this->orderId);

        if ($order === null || $order->status !== OrderStatus::Processing) {
            return;
        }

        $order->status = OrderStatus::Fulfilled;
        $order->save();

        OrderEvent::record(
            $order,
            'order.fulfilled',
            'Fulfillment job ran from the queue and marked the order fulfilled.',
        );
    }
}
