<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Entity;

use App\Domain\Entity\CartItem;
use App\Domain\Exception\InvalidCartException;
use App\Domain\ValueObject\Money;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

class CartItemTest extends TestCase
{
    #[Test]
    public function it_creates_cart_item_with_valid_data(): void
    {
        $unitPrice = new Money(2999, 'EUR');
        $item = new CartItem('SKU123', 'Product Name', 2, $unitPrice);
        
        $this->assertSame('SKU123', $item->getSku());
        $this->assertSame('Product Name', $item->getName());
        $this->assertSame(2, $item->getQuantity());
        $this->assertSame($unitPrice, $item->getUnitPrice());
    }
    
    #[Test]
    public function it_calculates_line_total_correctly(): void
    {
        $unitPrice = new Money(2999, 'EUR'); // €29.99
        $item = new CartItem('SKU123', 'Product', 3, $unitPrice);
        
        $lineTotal = $item->getLineTotal();
        
        $this->assertSame(8997, $lineTotal->getCents()); // €89.97
        $this->assertSame('EUR', $lineTotal->getCurrency());
    }
    
    #[Test]
    public function it_calculates_line_total_with_quantity_one(): void
    {
        $unitPrice = new Money(1500, 'EUR'); // €15.00
        $item = new CartItem('SKU456', 'Product', 1, $unitPrice);
        
        $lineTotal = $item->getLineTotal();
        
        $this->assertSame(1500, $lineTotal->getCents());
    }
    
    #[Test]
    public function it_throws_exception_for_zero_quantity(): void
    {
        $this->expectException(InvalidCartException::class);
        $this->expectExceptionMessage('Quantity must be positive');
        
        $unitPrice = new Money(1000, 'EUR');
        new CartItem('SKU789', 'Product', 0, $unitPrice);
    }
    
    #[Test]
    public function it_throws_exception_for_negative_quantity(): void
    {
        $this->expectException(InvalidCartException::class);
        $this->expectExceptionMessage('Quantity must be positive');
        
        $unitPrice = new Money(1000, 'EUR');
        new CartItem('SKU789', 'Product', -1, $unitPrice);
    }
    
    #[Test]
    public function it_handles_large_quantities(): void
    {
        $unitPrice = new Money(100, 'EUR'); // €1.00
        $item = new CartItem('SKU999', 'Product', 100, $unitPrice);
        
        $lineTotal = $item->getLineTotal();
        
        $this->assertSame(10000, $lineTotal->getCents()); // €100.00
    }
}
