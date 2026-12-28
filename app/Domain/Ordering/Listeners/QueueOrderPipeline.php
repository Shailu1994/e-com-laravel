<?php

namespace App\Domain\Ordering\Listeners;

use App\Domain\Ordering\Events\OrderPlaced;
use App\Domain\Ordering\Jobs\MarkOrderFulfilled;
use App\Domain\Ordering\Jobs\SendOrderConfirmation;
use App\Models\OrderEvent;
use Illuminate\Support\Facades\Bus;

class QueueOrderPipeline
{
    public function handle(OrderPlaced $event): void
    {
        OrderEvent::record(
            $event->order,
            'pipeline.queued',
            'OrderPlaced was handled after commit. Confirmation and fulfillment were pushed onto the queue.',
        );

        Bus::chain([
            new SendOrderConfirmation($event->order->id),
            new MarkOrderFulfilled($event->order->id),
        ])->dispatch();
    }
}
