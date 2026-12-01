<?php

declare(strict_types=1);

namespace App\Common\Swagger;

use OpenApi\Attributes as OA;

/**
 * Root OpenAPI 3.1 metadata and security scheme definitions.
 */
#[OA\OpenApi(
    openapi: '3.1.0',
    security: [['bearerAuth' => []]],
)]
#[OA\Info(
    version: '1.0.0',
    title: 'CodeIgniter 4 REST API Template',
    description: 'Production-ready CodeIgniter 4 REST API starter with OpenAPI 3.1 documentation, DTO validation, rate limiting, security headers, and structured logging.',
)]
#[OA\Server(
    url: '/',
    description: 'Current API Server',
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'Enter JWT Bearer token to authorize protected requests.',
)]
final class OpenApiSpec {}
