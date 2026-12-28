<?php

namespace App\Domain\Ordering\Exceptions;

use RuntimeException;

final class EmptyCart extends RuntimeException
{
    public static function make(): self
    {
        return new self('Your cart is empty.');
    }
}
