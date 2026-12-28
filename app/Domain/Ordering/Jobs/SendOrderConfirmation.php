<?php

namespace App\Domain\Ordering\Jobs;

use App\Domain\Ordering\OrderStatus;
use App\Models\Order;
use App\Models\OrderEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendOrderConfirmation implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $orderId)
    {
    }

    public function handle(): void
    {
        $order = Order::query()->find($this->orderId);

        if ($order === null || $order->status !== OrderStatus::Placed) {
            return;
        }

        $order->status = OrderStatus::Processing;
        $order->save();

        OrderEvent::record(
            $order,
            'order.confirmation_sent',
            'Confirmation job ran from the queue. In production this job would send mail.',
        );
    }
}
