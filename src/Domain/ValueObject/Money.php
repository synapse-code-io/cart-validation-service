<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

/**
 * Value Object representing a monetary amount in CENTS.
 * 
 * Example: €29.99 = 2999 cents
 */
final readonly class Money
{
    public function __construct(
        private int $cents,
        private string $currency = 'EUR'
    ) {
        if ($cents < 0) {
            throw new \InvalidArgumentException('Amount cannot be negative');
        }
    }
    
    public function getCents(): int
    {
        return $this->cents;
    }
    
    public function getCurrency(): string
    {
        return $this->currency;
    }
    
    public function add(Money $other): Money
    {
        $this->ensureSameCurrency($other);
        return new Money($this->cents + $other->cents, $this->currency);
    }
    
    public function subtract(Money $other): Money
    {
        $this->ensureSameCurrency($other);
        $result = $this->cents - $other->cents;
        
        if ($result < 0) {
            throw new \InvalidArgumentException('Subtraction would result in negative amount');
        }
        
        return new Money($result, $this->currency);
    }
    
    public function multiply(int $quantity): Money
    {
        if ($quantity < 0) {
            throw new \InvalidArgumentException('Quantity cannot be negative');
        }
        
        return new Money($this->cents * $quantity, $this->currency);
    }
    
    public function percentage(Percentage $percent): Money
    {
        $amount = (int) ceil($this->cents * $percent->asDecimal());
        return new Money($amount, $this->currency);
    }
    
    public function isZero(): bool
    {
        return $this->cents === 0;
    }
    
    public function isGreaterThan(Money $other): bool
    {
        $this->ensureSameCurrency($other);
        return $this->cents > $other->cents;
    }
    
    public function equals(Money $other): bool
    {
        return $this->cents === $other->cents && $this->currency === $other->currency;
    }
    
    private function ensureSameCurrency(Money $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException(
                sprintf('Cannot operate on different currencies: %s and %s', $this->currency, $other->currency)
            );
        }
    }
}
