<?php

declare(strict_types=1);

namespace App\Application\DTO;

/**
 * DTO representing the result of cart validation.
 */
final readonly class CartResult
{
    public function __construct(
        public bool $success,
        public array $cart,               // Cart details
        public string $currency,
        public ?array $error = null       // Error details if failed
    ) {}
}
