<?php

namespace App\Domain\Shared;

/**
 * Whole currency units (rupees). Kept as an integer so totals never use floats.
 */
final readonly class Money
{
    public function __construct(public int $amount)
    {
        if ($amount < 0) {
            throw new \InvalidArgumentException('Money cannot be negative.');
        }
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function add(self $other): self
    {
        return new self($this->amount + $other->amount);
    }

    public function multiply(int $quantity): self
    {
        return new self($this->amount * $quantity);
    }

    public function format(): string
    {
        return '₹'.number_format($this->amount);
    }
}
