<?php

declare(strict_types=1);

namespace App\Application\DTO;

use App\Domain\ValueObject\Money;
use App\Domain\ValueObject\Percentage;

/**
 * DTO representing the result of tax calculation.
 */
final readonly class TaxResult
{
    public function __construct(
        public Percentage $rate,
        public Money $amount,
        public bool $included,
        public Money $total
    ) {}
}
