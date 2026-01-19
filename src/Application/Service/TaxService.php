<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\DTO\TaxResult;
use App\Domain\Exception\InvalidCountryException;
use App\Domain\Service\CartCalculator;
use App\Domain\ValueObject\Money;
use App\Domain\ValueObject\Percentage;

/**
 * Application service for tax calculations.
 * Provides tax rates and handles taxation models.
 */
final readonly class TaxService
{
    private const TAX_RATES = [
        'FR' => 20.0,
        'DE' => 19.0,
        'US' => 0.0,
        'CA' => 5.0,
    ];
    
    public function __construct(
        private CartCalculator $calculator
    ) {}
    
    /**
     * Get the tax rate for a given country code.
     * 
     * @throws InvalidCountryException if country code is not supported
     */
    public function getTaxRate(string $countryCode): Percentage
    {
        if (!isset(self::TAX_RATES[$countryCode])) {
            throw new InvalidCountryException(
                "Country code '{$countryCode}' is not supported"
            );
        }
        
        return new Percentage(self::TAX_RATES[$countryCode]);
    }
    
    /**
     * Calculate tax based on country and taxation model.
     * 
     * @param Money $amount The subtotal after discount
     * @param string $countryCode ISO country code (FR, DE, US, CA)
     * @param bool $taxesIncluded Whether taxes are included in the price
     * @return TaxResult Tax calculation result
     * @throws InvalidCountryException if country code is not supported
     */
    public function calculateTax(
        Money $amount,
        string $countryCode,
        bool $taxesIncluded
    ): TaxResult {
        $taxRate = $this->getTaxRate($countryCode);
        
        if ($taxesIncluded) {
            // Taxes are included: extract tax amount for reporting
            $taxAmount = $this->calculator->extractTaxAmount($amount, $taxRate);
            $total = $this->calculator->calculateTaxIncluded($amount, $taxRate);
        } else {
            // Taxes are added: calculate tax and add to amount
            $taxAmount = $this->calculateTaxAddedAmount($amount, $taxRate);
            $total = $this->calculator->calculateTaxAdded($amount, $taxRate);
        }
        
        return new TaxResult(
            rate: $taxRate,
            amount: $taxAmount,
            included: $taxesIncluded,
            total: $total
        );
    }
    
    /**
     * Calculate the tax amount when taxes are added.
     * Formula: tax = amount × taxRate (rounded up with ceiling)
     */
    private function calculateTaxAddedAmount(Money $amount, Percentage $taxRate): Money
    {
        $taxAmount = (int) ceil($amount->getCents() * $taxRate->asDecimal());
        return new Money($taxAmount, $amount->getCurrency());
    }
}
