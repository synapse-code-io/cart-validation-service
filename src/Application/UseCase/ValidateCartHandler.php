<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Application\DTO\CartRequest;
use App\Application\DTO\CartResult;
use App\Application\Service\DiscountService;
use App\Application\Service\TaxService;
use App\Domain\Entity\CartItem;
use App\Domain\Exception\InvalidCartException;
use App\Domain\Service\CartCalculator;
use App\Domain\ValueObject\Money;

/**
 * Use case for validating a shopping cart and calculating totals.
 * Orchestrates domain services to perform cart validation workflow.
 */
final readonly class ValidateCartHandler
{
    public function __construct(
        private CartCalculator $calculator,
        private DiscountService $discountService,
        private TaxService $taxService
    ) {}

    /**
     * Handle cart validation request.
     *
     * @param CartRequest $request The cart validation request
     * @return CartResult The validation result with calculated totals
     * @throws InvalidCartException If cart is empty or has invalid items
     */
    public function handle(CartRequest $request): CartResult
    {
        // Validate cart is not empty
        if (empty($request->items)) {
            throw new InvalidCartException('Cart cannot be empty');
        }

        // Create CartItem entities from request items
        $cartItems = $this->createCartItems($request->items);

        // Calculate subtotal
        $subtotal = $this->calculator->calculateSubtotal($cartItems);

        // Resolve and apply discount if provided
        $discount = $this->discountService->resolveDiscount($request->discountCode);
        $discountResult = null;
        $subtotalAfterDiscount = $subtotal;

        if ($discount !== null) {
            $discountResult = $this->discountService->applyDiscount($subtotal, $discount);
            $subtotalAfterDiscount = $discountResult->subtotalAfterDiscount;
        }

        // Calculate taxes based on country and taxation model
        $taxResult = $this->taxService->calculateTax(
            $subtotalAfterDiscount,
            $request->countryCode,
            $request->taxesIncluded
        );

        // Build CartResult with all details
        $cartDetails = $this->buildCartDetails(
            $cartItems,
            $subtotal,
            $discountResult,
            $taxResult
        );

        return new CartResult(
            success: true,
            cart: $cartDetails,
            currency: $subtotal->getCurrency()
        );
    }

    /**
     * Create CartItem entities from request item arrays.
     *
     * @param array $items Array of item arrays with sku, name, quantity, unit_price
     * @return CartItem[] Array of CartItem entities
     * @throws InvalidCartException If any item has invalid data
     */
    private function createCartItems(array $items): array
    {
        $cartItems = [];

        foreach ($items as $item) {
            $unitPrice = new Money(
                $item['unit_price'],
                $item['currency'] ?? 'EUR'
            );

            $cartItems[] = new CartItem(
                sku: $item['sku'],
                name: $item['name'],
                quantity: $item['quantity'],
                unitPrice: $unitPrice
            );
        }

        return $cartItems;
    }

    /**
     * Build the cart details array for the response.
     *
     * @param CartItem[] $cartItems The cart items
     * @param Money $subtotal The subtotal before discount
     * @param \App\Application\DTO\DiscountResult|null $discountResult The discount result if applied
     * @param \App\Application\DTO\TaxResult $taxResult The tax calculation result
     * @return array The cart details array
     */
    private function buildCartDetails(
        array $cartItems,
        Money $subtotal,
        ?\App\Application\DTO\DiscountResult $discountResult,
        \App\Application\DTO\TaxResult $taxResult
    ): array {
        $items = [];
        foreach ($cartItems as $item) {
            $items[] = [
                'sku' => $item->getSku(),
                'name' => $item->getName(),
                'quantity' => $item->getQuantity(),
                'unit_price' => $item->getUnitPrice()->getCents(),
                'line_total' => $item->getLineTotal()->getCents(),
            ];
        }

        $cartDetails = [
            'items' => $items,
            'subtotal' => $subtotal->getCents(),
        ];

        // Add discount details if discount was applied
        if ($discountResult !== null) {
            $cartDetails['discount'] = [
                'code' => $discountResult->discount->code,
                'type' => $discountResult->discount->type,
                'value' => $discountResult->discount->value,
                'amount' => $discountResult->discountAmount->getCents(),
            ];
            $cartDetails['subtotal_after_discount'] = $discountResult->subtotalAfterDiscount->getCents();
        } else {
            $cartDetails['subtotal_after_discount'] = $subtotal->getCents();
        }

        // Add tax details
        $cartDetails['tax'] = [
            'rate' => $taxResult->rate->getValue(),
            'amount' => $taxResult->amount->getCents(),
            'included' => $taxResult->included,
        ];

        // Add final total
        $cartDetails['total'] = $taxResult->total->getCents();

        return $cartDetails;
    }
}
