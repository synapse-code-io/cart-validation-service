<?php

declare(strict_types=1);

namespace App\Application\DTO;

/**
 * DTO representing a cart validation request.
 */
final readonly class CartRequest
{
    public function __construct(
        public array $items,              // Array of item arrays
        public ?string $discountCode,     // Optional discount code
        public string $countryCode,       // ISO country code
        public bool $taxesIncluded        // Taxation model flag
    ) {}
}
