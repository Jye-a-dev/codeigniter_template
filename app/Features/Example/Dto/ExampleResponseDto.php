<?php

declare(strict_types=1);

namespace App\Features\Example\Dto;

use App\Features\Example\Models\ExampleModel;
use JsonSerializable;
use OpenApi\Attributes as OA;

/**
 * Outbound representation of an Example resource.
 */
#[OA\Schema(
    schema: 'ExampleResponseDto',
    required: ['id', 'name', 'description', 'status', 'createdAt', 'updatedAt'],
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000'),
        new OA\Property(property: 'name', type: 'string', example: 'Initial Seed Example'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Pre-seeded item for immediate API testing'),
        new OA\Property(property: 'status', type: 'string', enum: ['active', 'inactive', 'archived'], example: 'active'),
        new OA\Property(property: 'createdAt', type: 'string', format: 'date-time', example: '2026-12-01T12:00:00+00:00'),
        new OA\Property(property: 'updatedAt', type: 'string', format: 'date-time', example: '2026-12-01T12:00:00+00:00'),
    ],
)]
final readonly class ExampleResponseDto implements JsonSerializable
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $description,
        public string $status,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromModel(ExampleModel $model): self
    {
        return new self(
            id: $model->id,
            name: $model->name,
            description: $model->description,
            status: $model->status,
            createdAt: $model->createdAt,
            updatedAt: $model->updatedAt,
        );
    }

    /**
     * @return array{
     *     id: string,
     *     name: string,
     *     description: ?string,
     *     status: string,
     *     createdAt: string,
     *     updatedAt: string
     * }
     */
    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
            'status'      => $this->status,
            'createdAt'   => $this->createdAt,
            'updatedAt'   => $this->updatedAt,
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     name: string,
     *     description: ?string,
     *     status: string,
     *     createdAt: string,
     *     updatedAt: string
     * }
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
