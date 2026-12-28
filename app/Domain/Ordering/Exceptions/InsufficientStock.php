<?php

namespace App\Domain\Ordering\Exceptions;

use RuntimeException;

final class InsufficientStock extends RuntimeException
{
    public static function forProduct(string $name, int $requested, int $available): self
    {
        return new self("{$name} has {$available} in stock, which is less than the {$requested} requested. Nothing was saved.");
    }
}
