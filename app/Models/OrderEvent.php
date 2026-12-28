<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property string $type
 * @property string $message
 * @property Carbon $occurred_at
 */
#[Fillable(['order_id', 'type', 'message', 'occurred_at'])]
class OrderEvent extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public static function record(Order $order, string $type, string $message): self
    {
        return self::query()->create([
            'order_id' => $order->id,
            'type' => $type,
            'message' => $message,
            'occurred_at' => now(),
        ]);
    }
}
