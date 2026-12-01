<?php

declare(strict_types=1);

namespace App\Filters;

use App\Common\Config\EnvValidator;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Handles CORS headers and preflight OPTIONS requests based on CORS_ORIGIN.
 */
final class CorsFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        if (! $request instanceof IncomingRequest) {
            return null;
        }

        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            $response = Services::response();
            $this->applyCorsHeaders($request, $response);

            return $response->setStatusCode(204);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ResponseInterface
    {
        if ($request instanceof IncomingRequest) {
            $this->applyCorsHeaders($request, $response);
        }

        return $response;
    }

    private function applyCorsHeaders(IncomingRequest $request, ResponseInterface $response): void
    {
        $configured = EnvValidator::getCorsOrigin();
        $requestOrigin = $request->getHeaderLine('Origin');

        if ($configured === '*') {
            $response->setHeader('Access-Control-Allow-Origin', '*');
        } else {
            $allowed = array_filter(array_map('trim', explode(',', $configured)));
            if ($requestOrigin !== '' && in_array($requestOrigin, $allowed, true)) {
                $response->setHeader('Access-Control-Allow-Origin', $requestOrigin);
                $response->setHeader('Vary', 'Origin');
            } elseif ($allowed !== []) {
                $response->setHeader('Access-Control-Allow-Origin', reset($allowed));
                $response->setHeader('Vary', 'Origin');
            }
        }

        $response
            ->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
            ->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, X-Request-ID')
            ->setHeader('Access-Control-Expose-Headers', 'X-Request-ID, X-RateLimit-Limit, X-RateLimit-Remaining, Retry-After')
            ->setHeader('Access-Control-Max-Age', '86400');
    }
}
