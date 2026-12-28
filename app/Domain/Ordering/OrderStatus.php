<?php

namespace App\Domain\Ordering;

enum OrderStatus: string
{
    case Placed = 'placed';
    case Processing = 'processing';
    case Fulfilled = 'fulfilled';

    public function label(): string
    {
        return match ($this) {
            self::Placed => 'Placed',
            self::Processing => 'Processing',
            self::Fulfilled => 'Fulfilled',
        };
    }
}
