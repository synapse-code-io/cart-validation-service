<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\ValueObject;

use App\Domain\ValueObject\Money;
use App\Domain\ValueObject\Percentage;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

class MoneyTest extends TestCase
{
    #[Test]
    public function it_creates_money_with_valid_cents(): void
    {
        $money = new Money(2999, 'EUR');
        
        $this->assertSame(2999, $money->getCents());
        $this->assertSame('EUR', $money->getCurrency());
    }
    
    #[Test]
    public function it_throws_exception_for_negative_amount(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Amount cannot be negative');
        new Money(-100, 'EUR');
    }
    
    #[Test]
    public function it_adds_two_money_values(): void
    {
        $a = new Money(1000, 'EUR');
        $b = new Money(500, 'EUR');
        
        $result = $a->add($b);
        
        $this->assertSame(1500, $result->getCents());
        $this->assertSame('EUR', $result->getCurrency());
    }
    
    #[Test]
    public function it_subtracts_two_money_values(): void
    {
        $a = new Money(1000, 'EUR');
        $b = new Money(300, 'EUR');
        
        $result = $a->subtract($b);
        
        $this->assertSame(700, $result->getCents());
        $this->assertSame('EUR', $result->getCurrency());
    }
    
    #[Test]
    public function it_throws_when_subtraction_would_be_negative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Subtraction would result in negative amount');
        
        $a = new Money(500, 'EUR');
        $b = new Money(1000, 'EUR');
        
        $a->subtract($b);
    }
    
    #[Test]
    public function it_multiplies_by_quantity(): void
    {
        $unitPrice = new Money(2999, 'EUR');
        $result = $unitPrice->multiply(3);
        
        $this->assertSame(8997, $result->getCents());
        $this->assertSame('EUR', $result->getCurrency());
    }
    
    #[Test]
    public function it_multiplies_by_zero(): void
    {
        $money = new Money(1000, 'EUR');
        $result = $money->multiply(0);
        
        $this->assertSame(0, $result->getCents());
    }
    
    #[Test]
    public function it_calculates_percentage_with_ceiling_rounding(): void
    {
        $money = new Money(10000, 'EUR'); // €100.00
        $percentage = new Percentage(10.0); // 10%
        
        $result = $money->percentage($percentage);
        
        $this->assertSame(1000, $result->getCents()); // €10.00
    }
    
    #[Test]
    public function it_rounds_up_percentage_calculation(): void
    {
        $money = new Money(1001, 'EUR'); // €10.01
        $percentage = new Percentage(10.0); // 10%
        
        $result = $money->percentage($percentage);
        
        // 1001 * 0.10 = 100.1, ceiling = 101
        $this->assertSame(101, $result->getCents());
    }
    
    #[Test]
    public function it_checks_if_money_is_zero(): void
    {
        $zero = new Money(0, 'EUR');
        $nonZero = new Money(100, 'EUR');
        
        $this->assertTrue($zero->isZero());
        $this->assertFalse($nonZero->isZero());
    }
    
    #[Test]
    public function it_compares_money_values_with_is_greater_than(): void
    {
        $larger = new Money(1000, 'EUR');
        $smaller = new Money(500, 'EUR');
        
        $this->assertTrue($larger->isGreaterThan($smaller));
        $this->assertFalse($smaller->isGreaterThan($larger));
        $this->assertFalse($larger->isGreaterThan($larger));
    }
    
    #[Test]
    public function it_checks_equality_of_money_values(): void
    {
        $a = new Money(1000, 'EUR');
        $b = new Money(1000, 'EUR');
        $c = new Money(500, 'EUR');
        
        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($c));
    }
    
    #[Test]
    public function it_checks_equality_considers_currency(): void
    {
        $eur = new Money(1000, 'EUR');
        $usd = new Money(1000, 'USD');
        
        $this->assertFalse($eur->equals($usd));
    }
    
    #[Test]
    public function it_throws_when_adding_different_currencies(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot operate on different currencies');
        
        $eur = new Money(1000, 'EUR');
        $usd = new Money(1000, 'USD');
        
        $eur->add($usd);
    }
    
    #[Test]
    public function it_throws_when_subtracting_different_currencies(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot operate on different currencies');
        
        $eur = new Money(1000, 'EUR');
        $usd = new Money(500, 'USD');
        
        $eur->subtract($usd);
    }
    
    #[Test]
    public function it_throws_when_comparing_different_currencies(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot operate on different currencies');
        
        $eur = new Money(1000, 'EUR');
        $usd = new Money(500, 'USD');
        
        $eur->isGreaterThan($usd);
    }
    
    #[Test]
    public function it_returns_new_instance_on_operations(): void
    {
        $original = new Money(1000, 'EUR');
        $added = $original->add(new Money(500, 'EUR'));
        $multiplied = $original->multiply(2);
        
        $this->assertNotSame($original, $added);
        $this->assertNotSame($original, $multiplied);
        $this->assertSame(1000, $original->getCents()); // Original unchanged
    }
}
