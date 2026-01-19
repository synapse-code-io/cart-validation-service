<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

/**
 * Value Object representing a percentage.
 * 
 * Example: 20% = new Percentage(20.0)
 */
final readonly class Percentage
{
    public function __construct(
        private float $value
    ) {
        if ($value < 0 || $value > 100) {
            throw new \InvalidArgumentException('Percentage must be between 0 and 100');
        }
    }
    
    public function getValue(): float
    {
        return $this->value;
    }
    
    public function asDecimal(): float
    {
        return $this->value / 100;
    }
    
    public function apply(Money $amount): Money
    {
        return $amount->percentage($this);
    }
    
    public function equals(Percentage $other): bool
    {
        return abs($this->value - $other->value) < 0.0001;
    }
}
