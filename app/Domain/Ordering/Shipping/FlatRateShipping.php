<?php

namespace App\Domain\Ordering\Shipping;

use App\Domain\Shared\Money;

final class FlatRateShipping implements ShippingMethod
{
    public function __construct(private readonly int $rate = 99)
    {
    }

    public function name(): string
    {
        return 'Flat rate';
    }

    public function quote(int $subtotal): Money
    {
        return new Money($this->rate);
    }
}
