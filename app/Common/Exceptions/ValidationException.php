<?php

declare(strict_types=1);

namespace App\Common\Exceptions;

use Throwable;

/**
 * Thrown when request/DTO validation fails.
 */
final class ValidationException extends AppException
{
    /**
     * @param array<string, string> $errors
     */
    public function __construct(
        public readonly array $errors = [],
        string $message = 'Validation failed',
        int $statusCode = 422,
        ?Throwable $previous = null,
    ) {
        $resolvedMessage = $errors !== []
            ? sprintf('%s: %s', $message, implode('; ', array_values($errors)))
            : $message;

        parent::__construct($resolvedMessage, $statusCode, $previous);
    }
}
