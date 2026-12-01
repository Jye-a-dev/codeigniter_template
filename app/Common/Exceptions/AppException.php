<?php

declare(strict_types=1);

namespace App\Common\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Base domain/application exception carrying an HTTP status code.
 */
class AppException extends RuntimeException
{
    public function __construct(
        string $message = 'Application error',
        public readonly int $statusCode = 500,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
