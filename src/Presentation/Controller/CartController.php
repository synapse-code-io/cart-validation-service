<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Application\DTO\CartRequest;
use App\Application\UseCase\ValidateCartHandler;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Controller for cart validation endpoint.
 * Handles HTTP requests and delegates business logic to ValidateCartHandler.
 */
final readonly class CartController
{
    public function __construct(
        private ValidateCartHandler $handler
    ) {}

    /**
     * Validate cart and calculate totals.
     * 
     * @param Request $request HTTP request with cart data
     * @param Response $response HTTP response
     * @return Response JSON response with cart validation result
     */
    public function validate(Request $request, Response $response): Response
    {
        // Parse request body (already parsed by Slim's body parsing middleware)
        $body = $request->getParsedBody();

        // Map to CartRequest DTO
        $cartRequest = new CartRequest(
            items: $body['items'] ?? [],
            discountCode: $body['discount_code'] ?? null,
            countryCode: $body['country_code'] ?? '',
            taxesIncluded: $body['taxes_included'] ?? true
        );

        // Invoke ValidateCartHandler
        $result = $this->handler->handle($cartRequest);

        // Map CartResult to JSON response
        $responseData = [
            'success' => $result->success,
            'cart' => $result->cart,
            'currency' => $result->currency
        ];

        $response->getBody()->write(
            json_encode($responseData, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
        );

        return $response
            ->withStatus(200)
            ->withHeader('Content-Type', 'application/json');
    }
}
