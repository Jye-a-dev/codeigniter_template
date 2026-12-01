<?php

declare(strict_types=1);

namespace App\Common\Exceptions;

use App\Common\Config\EnvValidator;
use App\Common\Http\ApiResponse;
use CodeIgniter\Debug\BaseExceptionHandler;
use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Validation\Exceptions\ValidationException as FrameworkValidationException;
use Config\Exceptions as ExceptionsConfig;
use Throwable;

/**
 * Global exception handler returning unified JSON envelopes for all HTTP errors.
 */
final class ApiExceptionHandler extends BaseExceptionHandler implements ExceptionHandlerInterface
{
    public function __construct(ExceptionsConfig $config)
    {
        parent::__construct($config);
    }

    /**
     * @param CLIRequest|IncomingRequest $request
     */
    public function handle(
        Throwable $exception,
        RequestInterface $request,
        ResponseInterface $response,
        int $statusCode,
        int $exitCode,
    ): void {
        if (! $request instanceof IncomingRequest) {
            (new ExceptionHandler($this->config))->handle($exception, $request, $response, $statusCode, $exitCode);

            return;
        }

        [$resolvedStatus, $resolvedMessage] = $this->resolveStatusAndMessage($exception, $statusCode);

        $response
            ->setStatusCode($resolvedStatus)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('X-Frame-Options', 'DENY')
            ->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->setHeader('Access-Control-Allow-Origin', EnvValidator::getCorsOrigin())
            ->setJSON(ApiResponse::payload(false, null, $resolvedMessage));

        $requestId = $request->getHeaderLine('X-Request-ID');
        if ($requestId !== '') {
            $response->setHeader('X-Request-ID', $requestId);
        }

        $response->send();

        if (strcasecmp(ENVIRONMENT, 'testing') !== 0) {
            exit($exitCode);
        }
    }

    /**
     * @return array{int, string}
     */
    private function resolveStatusAndMessage(Throwable $exception, int $fallbackStatus): array
    {
        if ($exception instanceof AppException) {
            return [$this->clampHttpStatus($exception->statusCode), $exception->getMessage()];
        }

        if ($exception instanceof FrameworkValidationException) {
            return [422, $exception->getMessage() !== '' ? $exception->getMessage() : 'Validation failed'];
        }

        if ($exception instanceof PageNotFoundException) {
            return [404, $exception->getMessage() !== '' ? $exception->getMessage() : 'Resource not found'];
        }

        if ($exception instanceof HTTPException) {
            $code = $exception->getCode() >= 400 && $exception->getCode() <= 599
                ? $exception->getCode()
                : $this->clampHttpStatus($fallbackStatus);

            return [$code, $exception->getMessage() !== '' ? $exception->getMessage() : 'HTTP error'];
        }

        $status = $this->clampHttpStatus($fallbackStatus);
        if ($status < 400) {
            $status = 500;
        }

        $message = (strcasecmp(ENVIRONMENT, 'production') === 0 && $status >= 500)
            ? 'Internal server error'
            : ($exception->getMessage() !== '' ? $exception->getMessage() : 'Internal server error');

        return [$status, $message];
    }

    private function clampHttpStatus(int $status): int
    {
        return ($status >= 400 && $status <= 599) ? $status : 500;
    }
}
