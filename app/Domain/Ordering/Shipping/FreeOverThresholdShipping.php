<?php

namespace App\Domain\Ordering\Shipping;

use App\Domain\Shared\Money;

/**
 * Decorator: adds a free-shipping rule without editing the inner strategy.
 */
final class FreeOverThresholdShipping implements ShippingMethod
{
    public function __construct(
        private readonly ShippingMethod $inner,
        private readonly int $threshold = 50000,
    ) {
    }

    public function name(): string
    {
        return 'Free over '.$this->thresholdLabel().' (otherwise '.$this->inner->name().')';
    }

    public function quote(int $subtotal): Money
    {
        if ($subtotal >= $this->threshold) {
            return Money::zero();
        }

        return $this->inner->quote($subtotal);
    }

    public function threshold(): int
    {
        return $this->threshold;
    }

    private function thresholdLabel(): string
    {
        return (new Money($this->threshold))->format();
    }
}
