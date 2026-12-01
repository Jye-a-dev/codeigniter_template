<?php

declare(strict_types=1);

namespace App\Features\Example\Controllers;

use App\Common\Exceptions\ValidationException;
use App\Common\Http\ApiResponse;
use App\Common\Validation\DtoValidator;
use App\Controllers\BaseController;
use App\Features\Example\Dto\CreateExampleDto;
use App\Features\Example\Dto\UpdateExampleDto;
use App\Features\Example\Services\ExampleService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use OpenApi\Attributes as OA;

/**
 * Thin REST controller for Example CRUD operations.
 */
#[OA\Tag(name: 'Examples', description: 'CRUD operations for Example resources')]
final class ExampleController extends BaseController
{
    private readonly ExampleService $exampleService;

    private readonly DtoValidator $dtoValidator;

    public function __construct(
        ?ExampleService $exampleService = null,
        ?DtoValidator $dtoValidator = null,
    ) {
        $this->exampleService = $exampleService ?? Services::exampleService();
        $this->dtoValidator   = $dtoValidator ?? Services::dtoValidator();
    }

    #[OA\Get(
        path: '/api/examples',
        operationId: 'listExamples',
        summary: 'List all examples',
        tags: ['Examples'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Examples retrieved successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/ExampleResponseDto'),
                        ),
                        new OA\Property(property: 'message', type: 'string', example: 'Examples retrieved successfully'),
                        new OA\Property(property: 'timestamp', type: 'string', format: 'date-time'),
                    ],
                ),
            ),
        ],
    )]
    public function index(): ResponseInterface
    {
        return ApiResponse::success(
            $this->response,
            $this->exampleService->list(),
            'Examples retrieved successfully',
        );
    }

    #[OA\Get(
        path: '/api/examples/{id}',
        operationId: 'getExampleById',
        summary: 'Get a single example by ID',
        tags: ['Examples'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'Example UUID',
                schema: new OA\Schema(type: 'string', format: 'uuid'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Example retrieved successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'data', ref: '#/components/schemas/ExampleResponseDto'),
                        new OA\Property(property: 'message', type: 'string', example: 'Example retrieved successfully'),
                        new OA\Property(property: 'timestamp', type: 'string', format: 'date-time'),
                    ],
                ),
            ),
            new OA\Response(
                response: 404,
                description: 'Example not found',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiErrorResponse'),
            ),
        ],
    )]
    public function show(string $id): ResponseInterface
    {
        return ApiResponse::success(
            $this->response,
            $this->exampleService->getById($id),
            'Example retrieved successfully',
        );
    }

    #[OA\Post(
        path: '/api/examples',
        operationId: 'createExample',
        summary: 'Create a new example',
        tags: ['Examples'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/CreateExampleDto'),
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Example created successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'data', ref: '#/components/schemas/ExampleResponseDto'),
                        new OA\Property(property: 'message', type: 'string', example: 'Example created successfully'),
                        new OA\Property(property: 'timestamp', type: 'string', format: 'date-time'),
                    ],
                ),
            ),
            new OA\Response(
                response: 422,
                description: 'Validation failed',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiErrorResponse'),
            ),
        ],
    )]
    public function create(): ResponseInterface
    {
        $payload   = $this->dtoValidator->extractJsonPayload($this->incomingRequest());
        $validated = $this->dtoValidator->validate($payload, CreateExampleDto::rules());
        $dto       = CreateExampleDto::fromValidated($validated);

        return ApiResponse::created(
            $this->response,
            $this->exampleService->create($dto),
            'Example created successfully',
        );
    }

    #[OA\Patch(
        path: '/api/examples/{id}',
        operationId: 'updateExample',
        summary: 'Partially update an existing example',
        tags: ['Examples'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'Example UUID',
                schema: new OA\Schema(type: 'string', format: 'uuid'),
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UpdateExampleDto'),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Example updated successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'data', ref: '#/components/schemas/ExampleResponseDto'),
                        new OA\Property(property: 'message', type: 'string', example: 'Example updated successfully'),
                        new OA\Property(property: 'timestamp', type: 'string', format: 'date-time'),
                    ],
                ),
            ),
            new OA\Response(
                response: 404,
                description: 'Example not found',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'Validation failed',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiErrorResponse'),
            ),
        ],
    )]
    public function update(string $id): ResponseInterface
    {
        $payload   = $this->dtoValidator->extractJsonPayload($this->incomingRequest());
        $validated = $this->dtoValidator->validate($payload, UpdateExampleDto::rules());
        $dto       = UpdateExampleDto::fromValidated($validated, $payload);

        if (! $dto->hasAnyField()) {
            throw new ValidationException(['body' => 'At least one updatable field (name, description, status) is required']);
        }

        return ApiResponse::success(
            $this->response,
            $this->exampleService->update($id, $dto),
            'Example updated successfully',
        );
    }

    #[OA\Delete(
        path: '/api/examples/{id}',
        operationId: 'deleteExample',
        summary: 'Delete an example by ID',
        tags: ['Examples'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'Example UUID',
                schema: new OA\Schema(type: 'string', format: 'uuid'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Example deleted successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'data', type: 'object', nullable: true, example: null),
                        new OA\Property(property: 'message', type: 'string', example: 'Example deleted successfully'),
                        new OA\Property(property: 'timestamp', type: 'string', format: 'date-time'),
                    ],
                ),
            ),
            new OA\Response(
                response: 404,
                description: 'Example not found',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiErrorResponse'),
            ),
        ],
    )]
    public function delete(string $id): ResponseInterface
    {
        $this->exampleService->delete($id);

        return ApiResponse::success(
            $this->response,
            null,
            'Example deleted successfully',
        );
    }
}
