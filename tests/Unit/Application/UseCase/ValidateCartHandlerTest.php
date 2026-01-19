<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCase;

use App\Application\DTO\CartRequest;
use App\Application\Service\DiscountService;
use App\Application\Service\TaxService;
use App\Application\UseCase\ValidateCartHandler;
use App\Domain\Exception\InvalidCartException;
use App\Domain\Exception\InvalidDiscountCodeException;
use App\Domain\Service\CartCalculator;
use App\Infrastructure\Repository\DiscountRepository;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for ValidateCartHandler use case.
 * Tests all cart validation scenarios from specifications.
 */
final class ValidateCartHandlerTest extends TestCase
{
    private ValidateCartHandler $handler;
    private CartCalculator $calculator;
    private DiscountService $discountService;
    private TaxService $taxService;

    protected function setUp(): void
    {
        $this->calculator = new CartCalculator();
        $discountRepository = new DiscountRepository();
        $this->discountService = new DiscountService($discountRepository);
        $this->taxService = new TaxService($this->calculator);
        
        $this->handler = new ValidateCartHandler(
            $this->calculator,
            $this->discountService,
            $this->taxService
        );
    }

    /**
     * Test 1: Simple cart without discount (FR, taxes included)
     * 
     * Input: 2× 2999 + 1× 4999, country=FR, taxes_included=true, no discount
     * Expected: subtotal=10997, tax=1833, total=10997
     */
    public function testSimpleCartWithoutDiscountFranceTaxesIncluded(): void
    {
        $request = new CartRequest(
            items: [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Premium Widget',
                    'quantity' => 2,
                    'unit_price' => 2999,
                    'currency' => 'EUR'
                ],
                [
                    'sku' => 'PROD-002',
                    'name' => 'Basic Gadget',
                    'quantity' => 1,
                    'unit_price' => 4999,
                    'currency' => 'EUR'
                ]
            ],
            discountCode: null,
            countryCode: 'FR',
            taxesIncluded: true
        );

        $result = $this->handler->handle($request);

        $this->assertTrue($result->success);
        $this->assertEquals('EUR', $result->currency);
        $this->assertEquals(10997, $result->cart['subtotal']);
        $this->assertEquals(10997, $result->cart['subtotal_after_discount']);
        $this->assertEquals(20.0, $result->cart['tax']['rate']);
        $this->assertEquals(1833, $result->cart['tax']['amount']);
        $this->assertTrue($result->cart['tax']['included']);
        $this->assertEquals(10997, $result->cart['total']);
        
        // Verify items
        $this->assertCount(2, $result->cart['items']);
        $this->assertEquals(5998, $result->cart['items'][0]['line_total']);
        $this->assertEquals(4999, $result->cart['items'][1]['line_total']);
    }

    /**
     * Test 2: Percentage discount (SAVE10)
     * 
     * Input: 1× 10000, country=FR, taxes_included=true, discount=SAVE10
     * Expected: subtotal=10000, discount=1000, total=9000
     */
    public function testPercentageDiscountSave10(): void
    {
        $request = new CartRequest(
            items: [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 1,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            discountCode: 'SAVE10',
            countryCode: 'FR',
            taxesIncluded: true
        );

        $result = $this->handler->handle($request);

        $this->assertTrue($result->success);
        $this->assertEquals(10000, $result->cart['subtotal']);
        $this->assertEquals('SAVE10', $result->cart['discount']['code']);
        $this->assertEquals('percentage', $result->cart['discount']['type']);
        $this->assertEquals(10, $result->cart['discount']['value']);
        $this->assertEquals(1000, $result->cart['discount']['amount']);
        $this->assertEquals(9000, $result->cart['subtotal_after_discount']);
        $this->assertEquals(9000, $result->cart['total']);
    }

    /**
     * Test 3: Fixed amount discount (FLAT500)
     * 
     * Input: 1× 10000, country=FR, taxes_included=true, discount=FLAT500
     * Expected: subtotal=10000, discount=500, total=9500
     */
    public function testFixedAmountDiscountFlat500(): void
    {
        $request = new CartRequest(
            items: [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 1,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            discountCode: 'FLAT500',
            countryCode: 'FR',
            taxesIncluded: true
        );

        $result = $this->handler->handle($request);

        $this->assertTrue($result->success);
        $this->assertEquals(10000, $result->cart['subtotal']);
        $this->assertEquals('FLAT500', $result->cart['discount']['code']);
        $this->assertEquals('fixed', $result->cart['discount']['type']);
        $this->assertEquals(500, $result->cart['discount']['value']);
        $this->assertEquals(500, $result->cart['discount']['amount']);
        $this->assertEquals(9500, $result->cart['subtotal_after_discount']);
        $this->assertEquals(9500, $result->cart['total']);
    }

    /**
     * Test 4: Capped discount (WELCOME20)
     * 
     * Input: 1× 100000, country=FR, taxes_included=true, discount=WELCOME20
     * Expected: discount capped at 1000 (not 20000)
     */
    public function testCappedDiscountWelcome20(): void
    {
        $request = new CartRequest(
            items: [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Expensive Product',
                    'quantity' => 1,
                    'unit_price' => 100000,
                    'currency' => 'EUR'
                ]
            ],
            discountCode: 'WELCOME20',
            countryCode: 'FR',
            taxesIncluded: true
        );

        $result = $this->handler->handle($request);

        $this->assertTrue($result->success);
        $this->assertEquals(100000, $result->cart['subtotal']);
        $this->assertEquals('WELCOME20', $result->cart['discount']['code']);
        $this->assertEquals('capped_percentage', $result->cart['discount']['type']);
        $this->assertEquals(20, $result->cart['discount']['value']);
        // Discount should be capped at 1000, not 20% of 100000 (which would be 20000)
        $this->assertEquals(1000, $result->cart['discount']['amount']);
        $this->assertEquals(99000, $result->cart['subtotal_after_discount']);
        $this->assertEquals(99000, $result->cart['total']);
    }

    /**
     * Test 5: Taxes added (DE, taxes_included=false)
     * 
     * Input: 1× 10000, country=DE, taxes_included=false
     * Expected: subtotal=10000, tax=1900, total=11900
     */
    public function testTaxesAddedGermany(): void
    {
        $request = new CartRequest(
            items: [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 1,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            discountCode: null,
            countryCode: 'DE',
            taxesIncluded: false
        );

        $result = $this->handler->handle($request);

        $this->assertTrue($result->success);
        $this->assertEquals(10000, $result->cart['subtotal']);
        $this->assertEquals(10000, $result->cart['subtotal_after_discount']);
        $this->assertEquals(19.0, $result->cart['tax']['rate']);
        $this->assertEquals(1900, $result->cart['tax']['amount']);
        $this->assertFalse($result->cart['tax']['included']);
        $this->assertEquals(11900, $result->cart['total']);
    }

    /**
     * Test 6: Invalid discount code
     * 
     * Input: discount=INVALID123
     * Expected: InvalidDiscountCodeException
     */
    public function testInvalidDiscountCodeThrowsException(): void
    {
        $this->expectException(InvalidDiscountCodeException::class);

        $request = new CartRequest(
            items: [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 1,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            discountCode: 'INVALID123',
            countryCode: 'FR',
            taxesIncluded: true
        );

        $this->handler->handle($request);
    }

    /**
     * Test 7: Empty cart
     * 
     * Input: items=[]
     * Expected: InvalidCartException
     */
    public function testEmptyCartThrowsException(): void
    {
        $this->expectException(InvalidCartException::class);
        $this->expectExceptionMessage('Cart cannot be empty');

        $request = new CartRequest(
            items: [],
            discountCode: null,
            countryCode: 'FR',
            taxesIncluded: true
        );

        $this->handler->handle($request);
    }

    /**
     * Test 8: Invalid quantity (zero)
     * 
     * Input: quantity=0
     * Expected: InvalidCartException
     */
    public function testInvalidQuantityZeroThrowsException(): void
    {
        $this->expectException(InvalidCartException::class);
        $this->expectExceptionMessage('Quantity must be positive');

        $request = new CartRequest(
            items: [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 0,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            discountCode: null,
            countryCode: 'FR',
            taxesIncluded: true
        );

        $this->handler->handle($request);
    }

    /**
     * Test 8b: Invalid quantity (negative)
     * 
     * Input: quantity=-1
     * Expected: InvalidCartException
     */
    public function testInvalidQuantityNegativeThrowsException(): void
    {
        $this->expectException(InvalidCartException::class);
        $this->expectExceptionMessage('Quantity must be positive');

        $request = new CartRequest(
            items: [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => -1,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            discountCode: null,
            countryCode: 'FR',
            taxesIncluded: true
        );

        $this->handler->handle($request);
    }

    /**
     * Additional test: Verify discount with taxes added
     */
    public function testDiscountWithTaxesAdded(): void
    {
        $request = new CartRequest(
            items: [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 1,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            discountCode: 'SAVE10',
            countryCode: 'DE',
            taxesIncluded: false
        );

        $result = $this->handler->handle($request);

        $this->assertTrue($result->success);
        $this->assertEquals(10000, $result->cart['subtotal']);
        $this->assertEquals(1000, $result->cart['discount']['amount']);
        $this->assertEquals(9000, $result->cart['subtotal_after_discount']);
        // Tax should be calculated on discounted amount: 9000 * 0.19 = 1710
        $this->assertEquals(1710, $result->cart['tax']['amount']);
        $this->assertEquals(10710, $result->cart['total']);
    }

    /**
     * Additional test: Verify US with 0% tax
     */
    public function testUnitedStatesZeroTax(): void
    {
        $request = new CartRequest(
            items: [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 1,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            discountCode: null,
            countryCode: 'US',
            taxesIncluded: false
        );

        $result = $this->handler->handle($request);

        $this->assertTrue($result->success);
        $this->assertEquals(10000, $result->cart['subtotal']);
        $this->assertEquals(0.0, $result->cart['tax']['rate']);
        $this->assertEquals(0, $result->cart['tax']['amount']);
        $this->assertEquals(10000, $result->cart['total']);
    }

    /**
     * Additional test: Verify Canada with 5% GST
     */
    public function testCanadaGSTTaxesAdded(): void
    {
        $request = new CartRequest(
            items: [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 1,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            discountCode: null,
            countryCode: 'CA',
            taxesIncluded: false
        );

        $result = $this->handler->handle($request);

        $this->assertTrue($result->success);
        $this->assertEquals(10000, $result->cart['subtotal']);
        $this->assertEquals(5.0, $result->cart['tax']['rate']);
        $this->assertEquals(500, $result->cart['tax']['amount']);
        $this->assertEquals(10500, $result->cart['total']);
    }
}
