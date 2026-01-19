<?php

declare(strict_types=1);

namespace App\Application\DTO;

use App\Application\Model\Discount;
use App\Domain\ValueObject\Money;

/**
 * DTO representing the result of applying a discount.
 */
final readonly class DiscountResult
{
    public function __construct(
        public Discount $discount,
        public Money $discountAmount,
        public Money $subtotalAfterDiscount
    ) {}
}
