<?php

namespace App\Core;

/**
 * Thrown when a business rule blocks an operation. Mapped to REST error
 * response by App\Exceptions\Handler.
 */
class DomainException extends \RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $httpStatus = 400,
        public readonly ?array $fields = null,
    ) {
        parent::__construct($message);
    }
}
