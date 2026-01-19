<?php

declare(strict_types=1);

namespace App\Application\Model;

/**
 * Model representing a discount code with its rules.
 */
final readonly class Discount
{
    public function __construct(
        public string $code,
        public string $type,        // 'percentage', 'fixed', 'capped_percentage'
        public float|int $value,    // Percentage or cents
        public ?int $cap = null     // Maximum reduction in cents
    ) {}
}
