<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\ValueObject;

use App\Domain\ValueObject\Money;
use App\Domain\ValueObject\Percentage;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

class PercentageTest extends TestCase
{
    #[Test]
    public function it_creates_percentage_with_valid_value(): void
    {
        $percentage = new Percentage(20.0);
        
        $this->assertSame(20.0, $percentage->getValue());
    }
    
    #[Test]
    public function it_throws_exception_for_negative_value(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Percentage must be between 0 and 100');
        new Percentage(-1.0);
    }
    
    #[Test]
    public function it_throws_exception_for_value_above_100(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Percentage must be between 0 and 100');
        new Percentage(101.0);
    }
    
    #[Test]
    public function it_accepts_zero_percentage(): void
    {
        $percentage = new Percentage(0.0);
        
        $this->assertSame(0.0, $percentage->getValue());
    }
    
    #[Test]
    public function it_accepts_100_percentage(): void
    {
        $percentage = new Percentage(100.0);
        
        $this->assertSame(100.0, $percentage->getValue());
    }
    
    #[Test]
    public function it_converts_to_decimal(): void
    {
        $percentage = new Percentage(20.0);
        
        $this->assertSame(0.20, $percentage->asDecimal());
    }
    
    #[Test]
    public function it_converts_zero_to_decimal(): void
    {
        $percentage = new Percentage(0.0);
        
        $this->assertSame(0.0, $percentage->asDecimal());
    }
    
    #[Test]
    public function it_converts_100_to_decimal(): void
    {
        $percentage = new Percentage(100.0);
        
        $this->assertSame(1.0, $percentage->asDecimal());
    }
    
    #[Test]
    public function it_applies_percentage_to_money(): void
    {
        $money = new Money(10000, 'EUR'); // €100.00
        $percentage = new Percentage(10.0); // 10%
        
        $result = $percentage->apply($money);
        
        $this->assertSame(1000, $result->getCents()); // €10.00
    }
    
    #[Test]
    public function it_applies_percentage_with_rounding(): void
    {
        $money = new Money(1001, 'EUR'); // €10.01
        $percentage = new Percentage(10.0); // 10%
        
        $result = $percentage->apply($money);
        
        // 1001 * 0.10 = 100.1, ceiling = 101
        $this->assertSame(101, $result->getCents());
    }
    
    #[Test]
    public function it_applies_zero_percentage(): void
    {
        $money = new Money(10000, 'EUR');
        $percentage = new Percentage(0.0);
        
        $result = $percentage->apply($money);
        
        $this->assertSame(0, $result->getCents());
    }
    
    #[Test]
    public function it_applies_100_percentage(): void
    {
        $money = new Money(10000, 'EUR');
        $percentage = new Percentage(100.0);
        
        $result = $percentage->apply($money);
        
        $this->assertSame(10000, $result->getCents());
    }
    
    #[Test]
    public function it_checks_equality_of_same_percentages(): void
    {
        $a = new Percentage(20.0);
        $b = new Percentage(20.0);
        
        $this->assertTrue($a->equals($b));
    }
    
    #[Test]
    public function it_checks_equality_of_different_percentages(): void
    {
        $a = new Percentage(20.0);
        $b = new Percentage(10.0);
        
        $this->assertFalse($a->equals($b));
    }
    
    #[Test]
    public function it_checks_equality_with_floating_point_tolerance(): void
    {
        $a = new Percentage(20.0);
        $b = new Percentage(20.00001);
        
        $this->assertTrue($a->equals($b));
    }
}
