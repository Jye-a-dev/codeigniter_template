<?php

declare(strict_types=1);

namespace App\Features\Example\Controllers;

use App\Common\Http\ApiResponse;
use App\Controllers\BaseController;
use CodeIgniter\CodeIgniter;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

/**
 * Health check endpoint.
 */
#[OA\Tag(name: 'Health', description: 'Service health and runtime diagnostics')]
final class HealthController extends BaseController
{
    #[OA\Get(
        path: '/api/health',
        operationId: 'getHealth',
        summary: 'Check service health',
        tags: ['Health'],
        security: [],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Service is healthy',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'status', type: 'string', example: 'ok'),
                                new OA\Property(property: 'uptime', type: 'number', format: 'float', example: 0.012),
                                new OA\Property(property: 'environment', type: 'string', example: 'development'),
                                new OA\Property(property: 'version', type: 'string', example: '4.7.6'),
                            ],
                        ),
                        new OA\Property(property: 'message', type: 'string', example: 'Service is healthy'),
                        new OA\Property(property: 'timestamp', type: 'string', format: 'date-time'),
                    ],
                ),
            ),
        ],
    )]
    public function index(): ResponseInterface
    {
        $startedAt = isset($_SERVER['REQUEST_TIME_FLOAT']) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime(true);
        $uptime    = max(0.0, round(microtime(true) - $startedAt, 4));

        return ApiResponse::success(
            $this->response,
            [
                'status'      => 'ok',
                'uptime'      => $uptime,
                'environment' => ENVIRONMENT,
                'version'     => CodeIgniter::CI_VERSION,
            ],
            'Service is healthy',
        );
    }
}
