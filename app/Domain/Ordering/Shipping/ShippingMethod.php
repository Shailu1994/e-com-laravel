<?php

namespace App\Domain\Ordering\Shipping;

use App\Domain\Shared\Money;

/**
 * Strategy: checkout depends on this contract, not on a concrete rate.
 */
interface ShippingMethod
{
    public function name(): string;

    public function quote(int $subtotal): Money;
}
