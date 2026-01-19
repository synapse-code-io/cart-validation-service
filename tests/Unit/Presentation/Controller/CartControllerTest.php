<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Controller;

use App\Application\Service\DiscountService;
use App\Application\Service\TaxService;
use App\Application\UseCase\ValidateCartHandler;
use App\Domain\Exception\InvalidCartException;
use App\Domain\Exception\InvalidDiscountCodeException;
use App\Domain\Service\CartCalculator;
use App\Infrastructure\Repository\DiscountRepository;
use App\Presentation\Controller\CartController;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\StreamInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

/**
 * Unit tests for CartController.
 * Tests HTTP request/response handling and integration with ValidateCartHandler.
 */
final class CartControllerTest extends TestCase
{
    private CartController $controller;
    private ValidateCartHandler $handler;

    protected function setUp(): void
    {
        $calculator = new CartCalculator();
        $discountRepository = new DiscountRepository();
        $discountService = new DiscountService($discountRepository);
        $taxService = new TaxService($calculator);
        
        $this->handler = new ValidateCartHandler(
            $calculator,
            $discountService,
            $taxService
        );
        
        $this->controller = new CartController($this->handler);
    }

    /**
     * Test successful validation returns HTTP 200 with correct response structure.
     */
    public function testSuccessfulValidationReturnsHttp200(): void
    {
        $requestData = [
            'items' => [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 1,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            'discount_code' => null,
            'country_code' => 'FR',
            'taxes_included' => true
        ];

        $request = $this->createRequest($requestData);
        $response = (new ResponseFactory())->createResponse();

        $result = $this->controller->validate($request, $response);

        $this->assertEquals(200, $result->getStatusCode());
        $this->assertEquals('application/json', $result->getHeaderLine('Content-Type'));

        $body = (string) $result->getBody();
        $data = json_decode($body, true);

        $this->assertTrue($data['success']);
        $this->assertEquals('EUR', $data['currency']);
        $this->assertArrayHasKey('cart', $data);
        $this->assertArrayHasKey('items', $data['cart']);
        $this->assertArrayHasKey('subtotal', $data['cart']);
        $this->assertArrayHasKey('tax', $data['cart']);
        $this->assertArrayHasKey('total', $data['cart']);
    }

    /**
     * Test response structure matches expected format with all required fields.
     */
    public function testResponseStructureMatchesExpectedFormat(): void
    {
        $requestData = [
            'items' => [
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
            'discount_code' => 'SAVE10',
            'country_code' => 'FR',
            'taxes_included' => true
        ];

        $request = $this->createRequest($requestData);
        $response = (new ResponseFactory())->createResponse();

        $result = $this->controller->validate($request, $response);

        $body = (string) $result->getBody();
        $data = json_decode($body, true);

        // Verify top-level structure
        $this->assertArrayHasKey('success', $data);
        $this->assertArrayHasKey('cart', $data);
        $this->assertArrayHasKey('currency', $data);

        // Verify cart structure
        $cart = $data['cart'];
        $this->assertArrayHasKey('items', $cart);
        $this->assertArrayHasKey('subtotal', $cart);
        $this->assertArrayHasKey('discount', $cart);
        $this->assertArrayHasKey('subtotal_after_discount', $cart);
        $this->assertArrayHasKey('tax', $cart);
        $this->assertArrayHasKey('total', $cart);

        // Verify item structure
        $this->assertCount(2, $cart['items']);
        $item = $cart['items'][0];
        $this->assertArrayHasKey('sku', $item);
        $this->assertArrayHasKey('name', $item);
        $this->assertArrayHasKey('quantity', $item);
        $this->assertArrayHasKey('unit_price', $item);
        $this->assertArrayHasKey('line_total', $item);

        // Verify discount structure
        $discount = $cart['discount'];
        $this->assertArrayHasKey('code', $discount);
        $this->assertArrayHasKey('type', $discount);
        $this->assertArrayHasKey('value', $discount);
        $this->assertArrayHasKey('amount', $discount);

        // Verify tax structure
        $tax = $cart['tax'];
        $this->assertArrayHasKey('rate', $tax);
        $this->assertArrayHasKey('amount', $tax);
        $this->assertArrayHasKey('included', $tax);
    }

    /**
     * Test validation with discount code.
     */
    public function testValidationWithDiscountCode(): void
    {
        $requestData = [
            'items' => [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 1,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            'discount_code' => 'SAVE10',
            'country_code' => 'FR',
            'taxes_included' => true
        ];

        $request = $this->createRequest($requestData);
        $response = (new ResponseFactory())->createResponse();

        $result = $this->controller->validate($request, $response);

        $body = (string) $result->getBody();
        $data = json_decode($body, true);

        $this->assertTrue($data['success']);
        $this->assertEquals(10000, $data['cart']['subtotal']);
        $this->assertEquals('SAVE10', $data['cart']['discount']['code']);
        $this->assertEquals(1000, $data['cart']['discount']['amount']);
        $this->assertEquals(9000, $data['cart']['subtotal_after_discount']);
    }

    /**
     * Test validation with taxes added model.
     */
    public function testValidationWithTaxesAdded(): void
    {
        $requestData = [
            'items' => [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 1,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            'discount_code' => null,
            'country_code' => 'DE',
            'taxes_included' => false
        ];

        $request = $this->createRequest($requestData);
        $response = (new ResponseFactory())->createResponse();

        $result = $this->controller->validate($request, $response);

        $body = (string) $result->getBody();
        $data = json_decode($body, true);

        $this->assertTrue($data['success']);
        $this->assertEquals(10000, $data['cart']['subtotal']);
        $this->assertEquals(19.0, $data['cart']['tax']['rate']);
        $this->assertEquals(1900, $data['cart']['tax']['amount']);
        $this->assertFalse($data['cart']['tax']['included']);
        $this->assertEquals(11900, $data['cart']['total']);
    }

    /**
     * Test that domain exceptions are thrown (to be caught by error middleware).
     * Note: In production, the error middleware in public/index.php catches these
     * and returns HTTP 400 with error details.
     */
    public function testInvalidDiscountCodeThrowsException(): void
    {
        $this->expectException(InvalidDiscountCodeException::class);

        $requestData = [
            'items' => [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 1,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            'discount_code' => 'INVALID123',
            'country_code' => 'FR',
            'taxes_included' => true
        ];

        $request = $this->createRequest($requestData);
        $response = (new ResponseFactory())->createResponse();

        $this->controller->validate($request, $response);
    }

    /**
     * Test that empty cart throws exception (to be caught by error middleware).
     */
    public function testEmptyCartThrowsException(): void
    {
        $this->expectException(InvalidCartException::class);

        $requestData = [
            'items' => [],
            'discount_code' => null,
            'country_code' => 'FR',
            'taxes_included' => true
        ];

        $request = $this->createRequest($requestData);
        $response = (new ResponseFactory())->createResponse();

        $this->controller->validate($request, $response);
    }

    /**
     * Test that invalid quantity throws exception (to be caught by error middleware).
     */
    public function testInvalidQuantityThrowsException(): void
    {
        $this->expectException(InvalidCartException::class);

        $requestData = [
            'items' => [
                [
                    'sku' => 'PROD-001',
                    'name' => 'Test Product',
                    'quantity' => 0,
                    'unit_price' => 10000,
                    'currency' => 'EUR'
                ]
            ],
            'discount_code' => null,
            'country_code' => 'FR',
            'taxes_included' => true
        ];

        $request = $this->createRequest($requestData);
        $response = (new ResponseFactory())->createResponse();

        $this->controller->validate($request, $response);
    }

    /**
     * Helper method to create a mock request with parsed body.
     */
    private function createRequest(array $data): Request
    {
        $request = (new ServerRequestFactory())->createServerRequest('POST', '/api/cart/validate');
        return $request->withParsedBody($data);
    }
}
