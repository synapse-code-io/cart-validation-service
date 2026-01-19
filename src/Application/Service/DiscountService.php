<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\DTO\DiscountResult;
use App\Application\Model\Discount;
use App\Domain\Exception\InvalidDiscountCodeException;
use App\Domain\ValueObject\Money;
use App\Domain\ValueObject\Percentage;
use App\Infrastructure\Repository\DiscountRepository;

/**
 * Application service for resolving and applying discount codes.
 */
final readonly class DiscountService
{
    public function __construct(
        private DiscountRepository $repository
    ) {}

    /**
     * Resolve a discount code to a Discount object.
     *
     * @param string|null $code The discount code to resolve
     * @return Discount|null The discount if found, null if no code provided
     * @throws InvalidDiscountCodeException If the code is invalid
     */
    public function resolveDiscount(?string $code): ?Discount
    {
        if ($code === null) {
            return null;
        }

        $discount = $this->repository->findByCode($code);

        if ($discount === null) {
            throw new InvalidDiscountCodeException($code);
        }

        return $discount;
    }

    /**
     * Apply a discount to a subtotal.
     *
     * @param Money $subtotal The subtotal to apply the discount to
     * @param Discount $discount The discount to apply
     * @return DiscountResult The result of applying the discount
     */
    public function applyDiscount(Money $subtotal, Discount $discount): DiscountResult
    {
        $discountAmount = $this->calculateDiscountAmount($subtotal, $discount);

        // Cap discount at subtotal to prevent negative totals
        if ($discountAmount->isGreaterThan($subtotal)) {
            $discountAmount = $subtotal;
        }

        $subtotalAfterDiscount = $subtotal->subtract($discountAmount);

        return new DiscountResult(
            discount: $discount,
            discountAmount: $discountAmount,
            subtotalAfterDiscount: $subtotalAfterDiscount
        );
    }

    /**
     * Calculate the discount amount based on discount type.
     *
     * @param Money $subtotal The subtotal to calculate discount from
     * @param Discount $discount The discount to calculate
     * @return Money The calculated discount amount
     */
    private function calculateDiscountAmount(Money $subtotal, Discount $discount): Money
    {
        return match ($discount->type) {
            'percentage' => $this->calculatePercentageDiscount($subtotal, $discount),
            'fixed' => $this->calculateFixedDiscount($subtotal, $discount),
            'capped_percentage' => $this->calculateCappedPercentageDiscount($subtotal, $discount),
            default => throw new \InvalidArgumentException("Unknown discount type: {$discount->type}"),
        };
    }

    /**
     * Calculate a percentage discount.
     *
     * @param Money $subtotal The subtotal to calculate discount from
     * @param Discount $discount The discount with percentage value
     * @return Money The calculated discount amount
     */
    private function calculatePercentageDiscount(Money $subtotal, Discount $discount): Money
    {
        $percentage = new Percentage((float) $discount->value);
        return $percentage->apply($subtotal);
    }

    /**
     * Calculate a fixed amount discount.
     *
     * @param Money $subtotal The subtotal to calculate discount from
     * @param Discount $discount The discount with fixed value in cents
     * @return Money The calculated discount amount
     */
    private function calculateFixedDiscount(Money $subtotal, Discount $discount): Money
    {
        return new Money((int) $discount->value, $subtotal->getCurrency());
    }

    /**
     * Calculate a capped percentage discount.
     *
     * @param Money $subtotal The subtotal to calculate discount from
     * @param Discount $discount The discount with percentage value and cap
     * @return Money The calculated discount amount (capped at maximum)
     */
    private function calculateCappedPercentageDiscount(Money $subtotal, Discount $discount): Money
    {
        $percentage = new Percentage((float) $discount->value);
        $discountAmount = $percentage->apply($subtotal);

        // Apply cap if specified
        if ($discount->cap !== null) {
            $cap = new Money($discount->cap, $subtotal->getCurrency());
            if ($discountAmount->isGreaterThan($cap)) {
                return $cap;
            }
        }

        return $discountAmount;
    }
}
