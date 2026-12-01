<?php

declare(strict_types=1);

namespace App\Filters;

use App\Common\Config\EnvValidator;
use App\Common\Http\ApiResponse;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Applies token-bucket rate limiting via CodeIgniter's Throttler service.
 */
final class RateLimitFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        if (! $request instanceof IncomingRequest || strtoupper($request->getMethod()) === 'OPTIONS') {
            return null;
        }

        $throttler = Services::throttler();
        $max       = EnvValidator::getRateLimitMax();
        $window    = EnvValidator::getRateLimitWindow();
        $key       = 'rate_' . hash('sha256', $request->getIPAddress());

        if (! $throttler->check($key, $max, $window)) {
            $retryAfter = max(1, $throttler->getTokenTime());

            return ApiResponse::error(
                Services::response(),
                'Too many requests. Please try again later.',
                429,
            )
                ->setHeader('Retry-After', (string) $retryAfter)
                ->setHeader('X-RateLimit-Limit', (string) $max)
                ->setHeader('X-RateLimit-Remaining', '0');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ResponseInterface
    {
        if ($request instanceof IncomingRequest && ! $response->hasHeader('X-RateLimit-Limit')) {
            $response->setHeader('X-RateLimit-Limit', (string) EnvValidator::getRateLimitMax());
        }

        return $response;
    }
}
