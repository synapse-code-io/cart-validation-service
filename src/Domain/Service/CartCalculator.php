<?php

declare(strict_types=1);

namespace App\Domain\Service;

use App\Application\Model\Discount;
use App\Domain\Entity\CartItem;
use App\Domain\ValueObject\Money;
use App\Domain\ValueObject\Percentage;

/**
 * Domain service for cart calculations.
 * Pure business logic with no external dependencies.
 */
final class CartCalculator
{
    /**
     * Calculate the subtotal by summing all item line totals.
     * 
     * @param CartItem[] $items
     */
    public function calculateSubtotal(array $items): Money
    {
        if (empty($items)) {
            throw new \InvalidArgumentException('Cannot calculate subtotal for empty cart');
        }
        
        $subtotal = null;
        
        foreach ($items as $item) {
            $lineTotal = $item->getLineTotal();
            
            if ($subtotal === null) {
                $subtotal = $lineTotal;
            } else {
                $subtotal = $subtotal->add($lineTotal);
            }
        }
        
        return $subtotal;
    }
    
    /**
     * Apply discount to subtotal, respecting caps and preventing negative totals.
     */
    public function applyDiscount(Money $subtotal, Discount $discount): Money
    {
        $discountAmount = $this->calculateDiscountAmount($subtotal, $discount);
        
        // Ensure discount doesn't make total negative
        if ($discountAmount->isGreaterThan($subtotal)) {
            $discountAmount = $subtotal;
        }
        
        return $subtotal->subtract($discountAmount);
    }
    
    /**
     * Calculate tax amount when taxes are included in the price.
     * Formula: tax = amount - (amount / (1 + taxRate))
     */
    public function extractTaxAmount(Money $totalWithTax, Percentage $taxRate): Money
    {
        $divisor = 1 + $taxRate->asDecimal();
        $amountWithoutTax = (int) floor($totalWithTax->getCents() / $divisor);
        $taxAmount = $totalWithTax->getCents() - $amountWithoutTax;
        
        return new Money($taxAmount, $totalWithTax->getCurrency());
    }
    
    /**
     * Calculate the amount after extracting tax (taxes included model).
     * The total remains the same, but we extract the tax for reporting.
     */
    public function calculateTaxIncluded(Money $amount, Percentage $taxRate): Money
    {
        // When taxes are included, the final total is the same as the input amount
        return $amount;
    }
    
    /**
     * Calculate tax amount and add it to the amount (taxes added model).
     * Formula: tax = amount × taxRate (rounded up with ceiling)
     */
    public function calculateTaxAdded(Money $amount, Percentage $taxRate): Money
    {
        $taxAmount = (int) ceil($amount->getCents() * $taxRate->asDecimal());
        $tax = new Money($taxAmount, $amount->getCurrency());
        
        return $amount->add($tax);
    }
    
    /**
     * Calculate the discount amount based on discount type.
     */
    private function calculateDiscountAmount(Money $subtotal, Discount $discount): Money
    {
        return match ($discount->type) {
            'percentage' => $this->calculatePercentageDiscount($subtotal, $discount->value),
            'fixed' => $this->calculateFixedDiscount($subtotal, $discount->value),
            'capped_percentage' => $this->calculateCappedPercentageDiscount($subtotal, $discount->value, $discount->cap),
            default => throw new \InvalidArgumentException("Unknown discount type: {$discount->type}")
        };
    }
    
    /**
     * Calculate percentage discount.
     */
    private function calculatePercentageDiscount(Money $subtotal, float $percentage): Money
    {
        $percent = new Percentage($percentage);
        return $subtotal->percentage($percent);
    }
    
    /**
     * Calculate fixed amount discount.
     */
    private function calculateFixedDiscount(Money $subtotal, int $amount): Money
    {
        return new Money($amount, $subtotal->getCurrency());
    }
    
    /**
     * Calculate capped percentage discount.
     */
    private function calculateCappedPercentageDiscount(Money $subtotal, float $percentage, ?int $cap): Money
    {
        $percent = new Percentage($percentage);
        $discountAmount = $subtotal->percentage($percent);
        
        // Apply cap if specified
        if ($cap !== null) {
            $capMoney = new Money($cap, $subtotal->getCurrency());
            if ($discountAmount->isGreaterThan($capMoney)) {
                return $capMoney;
            }
        }
        
        return $discountAmount;
    }
}
