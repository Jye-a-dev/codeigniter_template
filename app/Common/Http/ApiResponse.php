<?php

declare(strict_types=1);

namespace App\Common\Http;

use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

/**
 * Unified JSON API response envelope builder.
 */
#[OA\Schema(
    schema: 'ApiErrorResponse',
    required: ['success', 'data', 'message', 'timestamp'],
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: false),
        new OA\Property(property: 'data', type: 'object', nullable: true, example: null),
        new OA\Property(property: 'message', type: 'string', example: 'Resource not found'),
        new OA\Property(property: 'timestamp', type: 'string', format: 'date-time', example: '2026-12-01T12:00:00+00:00'),
    ],
)]
final class ApiResponse
{
    public static function success(
        ResponseInterface $response,
        mixed $data = null,
        string $message = 'OK',
        int $statusCode = 200,
    ): ResponseInterface {
        return $response
            ->setStatusCode($statusCode)
            ->setJSON(self::payload(true, $data, $message));
    }

    public static function created(
        ResponseInterface $response,
        mixed $data = null,
        string $message = 'Created',
    ): ResponseInterface {
        return self::success($response, $data, $message, 201);
    }

    public static function error(
        ResponseInterface $response,
        string $message = 'Error',
        int $statusCode = 400,
        mixed $data = null,
    ): ResponseInterface {
        return $response
            ->setStatusCode($statusCode)
            ->setJSON(self::payload(false, $data, $message));
    }

    /**
     * @return array{success: bool, data: mixed, message: string, timestamp: string}
     */
    public static function payload(bool $success, mixed $data, string $message): array
    {
        return [
            'success'   => $success,
            'data'      => $data,
            'message'   => $message,
            'timestamp' => gmdate(DATE_ATOM),
        ];
    }
}
