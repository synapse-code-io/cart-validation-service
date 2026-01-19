<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Service;

use App\Application\Model\Discount;
use App\Domain\Entity\CartItem;
use App\Domain\Service\CartCalculator;
use App\Domain\ValueObject\Money;
use App\Domain\ValueObject\Percentage;
use PHPUnit\Framework\TestCase;

class CartCalculatorTest extends TestCase
{
    private CartCalculator $calculator;
    
    protected function setUp(): void
    {
        $this->calculator = new CartCalculator();
    }
    
    public function testCalculateSubtotalWithMultipleItems(): void
    {
        $items = [
            new CartItem('SKU1', 'Product 1', 2, new Money(2999)),
            new CartItem('SKU2', 'Product 2', 1, new Money(4999)),
            new CartItem('SKU3', 'Product 3', 3, new Money(1000)),
        ];
        
        $subtotal = $this->calculator->calculateSubtotal($items);
        
        // (2999 * 2) + (4999 * 1) + (1000 * 3) = 5998 + 4999 + 3000 = 13997
        $this->assertEquals(13997, $subtotal->getCents());
        $this->assertEquals('EUR', $subtotal->getCurrency());
    }
    
    public function testCalculateSubtotalWithSingleItem(): void
    {
        $items = [
            new CartItem('SKU1', 'Product 1', 5, new Money(1000)),
        ];
        
        $subtotal = $this->calculator->calculateSubtotal($items);
        
        $this->assertEquals(5000, $subtotal->getCents());
    }
    
    public function testApplyPercentageDiscount(): void
    {
        $subtotal = new Money(10000); // €100.00
        $discount = new Discount('SAVE10', 'percentage', 10);
        
        $result = $this->calculator->applyDiscount($subtotal, $discount);
        
        // 10% of 10000 = 1000, so 10000 - 1000 = 9000
        $this->assertEquals(9000, $result->getCents());
    }
    
    public function testApplyFixedDiscount(): void
    {
        $subtotal = new Money(10000); // €100.00
        $discount = new Discount('FLAT500', 'fixed', 500);
        
        $result = $this->calculator->applyDiscount($subtotal, $discount);
        
        // 10000 - 500 = 9500
        $this->assertEquals(9500, $result->getCents());
    }
    
    public function testApplyCappedPercentageDiscount(): void
    {
        $subtotal = new Money(10000); // €100.00
        $discount = new Discount('WELCOME20', 'capped_percentage', 20, 1000);
        
        $result = $this->calculator->applyDiscount($subtotal, $discount);
        
        // 20% of 10000 = 2000, but capped at 1000, so 10000 - 1000 = 9000
        $this->assertEquals(9000, $result->getCents());
    }
    
    public function testApplyCappedPercentageDiscountBelowCap(): void
    {
        $subtotal = new Money(3000); // €30.00
        $discount = new Discount('WELCOME20', 'capped_percentage', 20, 1000);
        
        $result = $this->calculator->applyDiscount($subtotal, $discount);
        
        // 20% of 3000 = 600 (below cap of 1000), so 3000 - 600 = 2400
        $this->assertEquals(2400, $result->getCents());
    }
    
    public function testDiscountCannotMakeTotalNegative(): void
    {
        $subtotal = new Money(500); // €5.00
        $discount = new Discount('FLAT500', 'fixed', 1000); // Discount larger than subtotal
        
        $result = $this->calculator->applyDiscount($subtotal, $discount);
        
        // Discount capped at subtotal, so result is 0
        $this->assertEquals(0, $result->getCents());
    }
    
    public function testExtractTaxAmountForTwentyPercent(): void
    {
        $totalWithTax = new Money(10000); // €100.00
        $taxRate = new Percentage(20.0);
        
        $taxAmount = $this->calculator->extractTaxAmount($totalWithTax, $taxRate);
        
        // Tax = 10000 - (10000 / 1.20) = 10000 - 8333 = 1667
        $this->assertEquals(1667, $taxAmount->getCents());
    }
    
    public function testExtractTaxAmountForNineteenPercent(): void
    {
        $totalWithTax = new Money(10000); // €100.00
        $taxRate = new Percentage(19.0);
        
        $taxAmount = $this->calculator->extractTaxAmount($totalWithTax, $taxRate);
        
        // Tax = 10000 - (10000 / 1.19) = 10000 - 8403 = 1597
        $this->assertEquals(1597, $taxAmount->getCents());
    }
    
    public function testCalculateTaxIncludedReturnsSameAmount(): void
    {
        $amount = new Money(10000);
        $taxRate = new Percentage(20.0);
        
        $result = $this->calculator->calculateTaxIncluded($amount, $taxRate);
        
        // When taxes are included, the total remains the same
        $this->assertEquals(10000, $result->getCents());
    }
    
    public function testCalculateTaxAddedWithTwentyPercent(): void
    {
        $amount = new Money(10000); // €100.00
        $taxRate = new Percentage(20.0);
        
        $result = $this->calculator->calculateTaxAdded($amount, $taxRate);
        
        // Tax = ceil(10000 * 0.20) = 2000, total = 10000 + 2000 = 12000
        $this->assertEquals(12000, $result->getCents());
    }
    
    public function testCalculateTaxAddedWithNineteenPercent(): void
    {
        $amount = new Money(10000); // €100.00
        $taxRate = new Percentage(19.0);
        
        $result = $this->calculator->calculateTaxAdded($amount, $taxRate);
        
        // Tax = ceil(10000 * 0.19) = 1900, total = 10000 + 1900 = 11900
        $this->assertEquals(11900, $result->getCents());
    }
    
    public function testCalculateTaxAddedWithZeroPercent(): void
    {
        $amount = new Money(10000); // €100.00
        $taxRate = new Percentage(0.0);
        
        $result = $this->calculator->calculateTaxAdded($amount, $taxRate);
        
        // No tax added
        $this->assertEquals(10000, $result->getCents());
    }
    
    public function testTaxRoundingWithCeiling(): void
    {
        $amount = new Money(10001); // Amount that produces fractional tax
        $taxRate = new Percentage(19.0);
        
        $result = $this->calculator->calculateTaxAdded($amount, $taxRate);
        
        // Tax = ceil(10001 * 0.19) = ceil(1900.19) = 1901
        // Total = 10001 + 1901 = 11902
        $this->assertEquals(11902, $result->getCents());
    }
}
