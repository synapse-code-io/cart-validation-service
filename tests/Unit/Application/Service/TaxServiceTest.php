<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Service;

use App\Application\Service\TaxService;
use App\Domain\Exception\InvalidCountryException;
use App\Domain\Service\CartCalculator;
use App\Domain\ValueObject\Money;
use PHPUnit\Framework\TestCase;

class TaxServiceTest extends TestCase
{
    private TaxService $taxService;
    
    protected function setUp(): void
    {
        $calculator = new CartCalculator();
        $this->taxService = new TaxService($calculator);
    }
    
    // Tax Extraction Tests (Taxes Included)
    
    public function testTaxExtractionForFrance20Percent(): void
    {
        $amount = new Money(10000); // €100.00 with tax included
        
        $result = $this->taxService->calculateTax($amount, 'FR', true);
        
        // Tax extraction: 10000 - (10000 / 1.20) = 10000 - 8333 = 1667
        $this->assertEquals(20.0, $result->rate->getValue());
        $this->assertEquals(1667, $result->amount->getCents());
        $this->assertTrue($result->included);
        $this->assertEquals(10000, $result->total->getCents()); // Total unchanged
    }
    
    public function testTaxExtractionForGermany19Percent(): void
    {
        $amount = new Money(10000); // €100.00 with tax included
        
        $result = $this->taxService->calculateTax($amount, 'DE', true);
        
        // Tax extraction: 10000 - (10000 / 1.19) = 10000 - 8403 = 1597
        $this->assertEquals(19.0, $result->rate->getValue());
        $this->assertEquals(1597, $result->amount->getCents());
        $this->assertTrue($result->included);
        $this->assertEquals(10000, $result->total->getCents());
    }
    
    public function testTaxExtractionForCanada5Percent(): void
    {
        $amount = new Money(10000); // €100.00 with tax included
        
        $result = $this->taxService->calculateTax($amount, 'CA', true);
        
        // Tax extraction: 10000 - (10000 / 1.05) = 10000 - 9523 = 477
        $this->assertEquals(5.0, $result->rate->getValue());
        $this->assertEquals(477, $result->amount->getCents());
        $this->assertTrue($result->included);
        $this->assertEquals(10000, $result->total->getCents());
    }
    
    // Tax Addition Tests (Taxes Added)
    
    public function testTaxAdditionForGermany19Percent(): void
    {
        $amount = new Money(10000); // €100.00 without tax
        
        $result = $this->taxService->calculateTax($amount, 'DE', false);
        
        // Tax addition: 10000 × 0.19 = 1900 (ceiling)
        $this->assertEquals(19.0, $result->rate->getValue());
        $this->assertEquals(1900, $result->amount->getCents());
        $this->assertFalse($result->included);
        $this->assertEquals(11900, $result->total->getCents()); // Total = amount + tax
    }
    
    public function testTaxAdditionForUnitedStates0Percent(): void
    {
        $amount = new Money(10000); // €100.00 without tax
        
        $result = $this->taxService->calculateTax($amount, 'US', false);
        
        // Tax addition: 10000 × 0.00 = 0
        $this->assertEquals(0.0, $result->rate->getValue());
        $this->assertEquals(0, $result->amount->getCents());
        $this->assertFalse($result->included);
        $this->assertEquals(10000, $result->total->getCents()); // Total unchanged
    }
    
    public function testTaxAdditionForCanada5Percent(): void
    {
        $amount = new Money(10000); // €100.00 without tax
        
        $result = $this->taxService->calculateTax($amount, 'CA', false);
        
        // Tax addition: 10000 × 0.05 = 500 (ceiling)
        $this->assertEquals(5.0, $result->rate->getValue());
        $this->assertEquals(500, $result->amount->getCents());
        $this->assertFalse($result->included);
        $this->assertEquals(10500, $result->total->getCents()); // Total = amount + tax
    }
    
    // Taxation Model Tests
    
    public function testTaxesIncludedModelFinalTotalEqualsSubtotal(): void
    {
        $amount = new Money(9897); // Subtotal after discount
        
        $result = $this->taxService->calculateTax($amount, 'FR', true);
        
        // When taxes are included, final total should equal the input amount
        $this->assertEquals($amount->getCents(), $result->total->getCents());
        $this->assertTrue($result->included);
    }
    
    public function testTaxesAddedModelFinalTotalEqualsSubtotalPlusTax(): void
    {
        $amount = new Money(9897); // Subtotal after discount
        
        $result = $this->taxService->calculateTax($amount, 'DE', false);
        
        // When taxes are added, final total should equal amount + tax
        $expectedTax = (int) ceil(9897 * 0.19); // 1881
        $expectedTotal = 9897 + $expectedTax; // 11778
        
        $this->assertEquals($expectedTax, $result->amount->getCents());
        $this->assertEquals($expectedTotal, $result->total->getCents());
        $this->assertFalse($result->included);
    }
    
    // Error Handling Tests
    
    public function testUnsupportedCountryCodeThrowsException(): void
    {
        $this->expectException(InvalidCountryException::class);
        $this->expectExceptionMessage("Country code 'XX' is not supported");
        
        $amount = new Money(10000);
        $this->taxService->calculateTax($amount, 'XX', true);
    }
    
    public function testGetTaxRateForSupportedCountries(): void
    {
        $frRate = $this->taxService->getTaxRate('FR');
        $deRate = $this->taxService->getTaxRate('DE');
        $usRate = $this->taxService->getTaxRate('US');
        $caRate = $this->taxService->getTaxRate('CA');
        
        $this->assertEquals(20.0, $frRate->getValue());
        $this->assertEquals(19.0, $deRate->getValue());
        $this->assertEquals(0.0, $usRate->getValue());
        $this->assertEquals(5.0, $caRate->getValue());
    }
    
    public function testGetTaxRateForUnsupportedCountryThrowsException(): void
    {
        $this->expectException(InvalidCountryException::class);
        
        $this->taxService->getTaxRate('BR');
    }
}
