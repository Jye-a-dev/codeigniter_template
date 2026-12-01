<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Propagates or generates X-Request-ID and emits structured request logs.
 */
final class RequestIdFilter implements FilterInterface
{
    /** @var array<int, float> */
    private static array $startTimes = [];

    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        if (! $request instanceof IncomingRequest) {
            return null;
        }

        $requestId = trim($request->getHeaderLine('X-Request-ID'));
        if ($requestId === '') {
            $requestId = $this->generateUuidV4();
            $request->setHeader('X-Request-ID', $requestId);
        }

        self::$startTimes[spl_object_id($request)] = microtime(true);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ResponseInterface
    {
        if (! $request instanceof IncomingRequest) {
            return $response;
        }

        $requestId = trim($request->getHeaderLine('X-Request-ID'));
        if ($requestId === '') {
            $requestId = $this->generateUuidV4();
        }

        $response->setHeader('X-Request-ID', $requestId);

        $objectId   = spl_object_id($request);
        $startedAt  = self::$startTimes[$objectId] ?? microtime(true);
        unset(self::$startTimes[$objectId]);
        $durationMs = round((microtime(true) - $startedAt) * 1000, 2);

        $payload = json_encode([
            'event'       => 'http_request',
            'request_id'  => $requestId,
            'method'      => strtoupper($request->getMethod()),
            'path'        => '/' . ltrim($request->getUri()->getPath(), '/'),
            'status'      => $response->getStatusCode(),
            'duration_ms' => $durationMs,
            'ip'          => $request->getIPAddress(),
        ], JSON_UNESCAPED_SLASHES);

        if ($payload !== false) {
            log_message('info', $payload);
        }

        return $response;
    }

    private function generateUuidV4(): string
    {
        $bytes    = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
