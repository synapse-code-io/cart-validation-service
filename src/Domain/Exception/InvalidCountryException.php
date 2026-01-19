<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Thrown when an unsupported country code is provided.
 */
class InvalidCountryException extends DomainException
{
    public function getErrorCode(): string
    {
        return 'INVALID_COUNTRY';
    }
}
