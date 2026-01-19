<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Application\Model\Discount;

/**
 * Repository for discount code definitions.
 * Uses in-memory storage for this implementation.
 */
final class DiscountRepository
{
    /**
     * @var array<string, array{type: string, value: float|int, cap?: int}>
     */
    private array $discounts = [
        'SAVE10' => [
            'type' => 'percentage',
            'value' => 10,
        ],
        'FLAT500' => [
            'type' => 'fixed',
            'value' => 500,
        ],
        'WELCOME20' => [
            'type' => 'capped_percentage',
            'value' => 20,
            'cap' => 1000,
        ],
    ];

    /**
     * Find a discount by its code.
     *
     * @param string $code The discount code to search for
     * @return Discount|null The discount if found, null otherwise
     */
    public function findByCode(string $code): ?Discount
    {
        if (!isset($this->discounts[$code])) {
            return null;
        }

        $definition = $this->discounts[$code];

        return new Discount(
            code: $code,
            type: $definition['type'],
            value: $definition['value'],
            cap: $definition['cap'] ?? null
        );
    }
}
