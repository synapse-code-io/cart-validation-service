<?php

declare(strict_types=1);

use DI\ContainerBuilder;

return function (ContainerBuilder $containerBuilder): void {
    
    $containerBuilder->addDefinitions([
        // ========================================
        // Domain Layer
        // ========================================
        \App\Domain\Service\CartCalculator::class => \DI\autowire(),
        
        // ========================================
        // Infrastructure Layer
        // ========================================
        \App\Infrastructure\Repository\DiscountRepository::class => \DI\autowire(),
        
        // ========================================
        // Application Layer
        // ========================================
        \App\Application\Service\DiscountService::class => \DI\autowire(),
        \App\Application\Service\TaxService::class => \DI\autowire(),
        \App\Application\UseCase\ValidateCartHandler::class => \DI\autowire(),
        
        // ========================================
        // Presentation Layer
        // ========================================
        \App\Presentation\Controller\CartController::class => \DI\autowire(),
    ]);
};
