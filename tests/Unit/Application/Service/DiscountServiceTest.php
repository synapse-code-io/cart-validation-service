<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Service;

use App\Application\Service\DiscountService;
use App\Domain\Exception\InvalidDiscountCodeException;
use App\Domain\ValueObject\Money;
use App\Infrastructure\Repository\DiscountRepository;
use PHPUnit\Framework\TestCase;

class DiscountServiceTest extends TestCase
{
    private DiscountService $discountService;
    
    protected function setUp(): void
    {
        $repository = new DiscountRepository();
        $this->discountService = new DiscountService($repository);
    }
    
    public function testSave10DiscountTenPercentReduction(): void
    {
        $subtotal = new Money(10000); // €100.00
        $discount = $this->discountService->resolveDiscount('SAVE10');
        
        $result = $this->discountService->applyDiscount($subtotal, $discount);
        
        // 10% of 10000 = 1000
        $this->assertEquals(1000, $result->discountAmount->getCents());
        $this->assertEquals(9000, $result->subtotalAfterDiscount->getCents());
        $this->assertEquals('SAVE10', $result->discount->code);
        $this->assertEquals('percentage', $result->discount->type);
    }
    
    public function testFlat500DiscountFixedReduction(): void
    {
        $subtotal = new Money(10000); // €100.00
        $discount = $this->discountService->resolveDiscount('FLAT500');
        
        $result = $this->discountService->applyDiscount($subtotal, $discount);
        
        // Fixed 500 cents discount
        $this->assertEquals(500, $result->discountAmount->getCents());
        $this->assertEquals(9500, $result->subtotalAfterDiscount->getCents());
        $this->assertEquals('FLAT500', $result->discount->code);
        $this->assertEquals('fixed', $result->discount->type);
    }
    
    public function testWelcome20DiscountCappedAtOneThousand(): void
    {
        $subtotal = new Money(10000); // €100.00
        $discount = $this->discountService->resolveDiscount('WELCOME20');
        
        $result = $this->discountService->applyDiscount($subtotal, $discount);
        
        // 20% of 10000 = 2000, but capped at 1000
        $this->assertEquals(1000, $result->discountAmount->getCents());
        $this->assertEquals(9000, $result->subtotalAfterDiscount->getCents());
        $this->assertEquals('WELCOME20', $result->discount->code);
        $this->assertEquals('capped_percentage', $result->discount->type);
    }
    
    public function testWelcome20DiscountBelowCap(): void
    {
        $subtotal = new Money(3000); // €30.00
        $discount = $this->discountService->resolveDiscount('WELCOME20');
        
        $result = $this->discountService->applyDiscount($subtotal, $discount);
        
        // 20% of 3000 = 600 (below cap of 1000)
        $this->assertEquals(600, $result->discountAmount->getCents());
        $this->assertEquals(2400, $result->subtotalAfterDiscount->getCents());
    }
    
    public function testInvalidDiscountCodeThrowsException(): void
    {
        $this->expectException(InvalidDiscountCodeException::class);
        $this->expectExceptionMessage("The discount code 'INVALID' is not valid");
        
        $this->discountService->resolveDiscount('INVALID');
    }
    
    public function testDiscountCappingWhenExceedsSubtotal(): void
    {
        $subtotal = new Money(300); // €3.00
        $discount = $this->discountService->resolveDiscount('FLAT500');
        
        $result = $this->discountService->applyDiscount($subtotal, $discount);
        
        // Discount of 500 exceeds subtotal of 300, so capped at 300
        $this->assertEquals(300, $result->discountAmount->getCents());
        $this->assertEquals(0, $result->subtotalAfterDiscount->getCents());
    }
    
    public function testNoDiscountCodeProvidedReturnsNull(): void
    {
        $discount = $this->discountService->resolveDiscount(null);
        
        $this->assertNull($discount);
    }
}
