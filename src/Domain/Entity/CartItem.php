<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\InvalidCartException;
use App\Domain\ValueObject\Money;

/**
 * Entity representing a single line item in a shopping cart.
 */
final readonly class CartItem
{
    public function __construct(
        private string $sku,
        private string $name,
        private int $quantity,
        private Money $unitPrice
    ) {
        if ($quantity <= 0) {
            throw new InvalidCartException('Quantity must be positive');
        }
    }
    
    public function getSku(): string
    {
        return $this->sku;
    }
    
    public function getName(): string
    {
        return $this->name;
    }
    
    public function getQuantity(): int
    {
        return $this->quantity;
    }
    
    public function getUnitPrice(): Money
    {
        return $this->unitPrice;
    }
    
    public function getLineTotal(): Money
    {
        return $this->unitPrice->multiply($this->quantity);
    }
}
