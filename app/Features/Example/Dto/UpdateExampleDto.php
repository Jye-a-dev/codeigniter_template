<?php

declare(strict_types=1);

namespace App\Features\Example\Dto;

use OpenApi\Attributes as OA;

/**
 * Validated DTO for partially updating an Example resource.
 */
#[OA\Schema(
    schema: 'UpdateExampleDto',
    properties: [
        new OA\Property(property: 'name', type: 'string', minLength: 2, maxLength: 120, example: 'Updated Example Name'),
        new OA\Property(property: 'description', type: 'string', maxLength: 500, nullable: true, example: 'Updated description'),
        new OA\Property(property: 'status', type: 'string', enum: ['active', 'inactive', 'archived'], example: 'inactive'),
    ],
)]
final readonly class UpdateExampleDto
{
    public function __construct(
        public ?string $name = null,
        public ?string $description = null,
        public ?string $status = null,
        public bool $hasName = false,
        public bool $hasDescription = false,
        public bool $hasStatus = false,
    ) {}

    /**
     * @return array<string, string>
     */
    public static function rules(): array
    {
        return [
            'name'        => 'if_exist|string|min_length[2]|max_length[120]',
            'description' => 'if_exist|permit_empty|string|max_length[500]',
            'status'      => 'if_exist|in_list[active,inactive,archived]',
        ];
    }

    /**
     * @param array<string, mixed> $validated
     * @param array<string, mixed> $rawPayload
     */
    public static function fromValidated(array $validated, array $rawPayload): self
    {
        $hasName        = array_key_exists('name', $rawPayload);
        $hasDescription = array_key_exists('description', $rawPayload);
        $hasStatus      = array_key_exists('status', $rawPayload);

        $description = null;
        if ($hasDescription && is_string($validated['description'] ?? null)) {
            $trimmed     = trim($validated['description']);
            $description = $trimmed !== '' ? $trimmed : null;
        }

        return new self(
            name: $hasName ? trim((string) $validated['name']) : null,
            description: $description,
            status: $hasStatus ? (string) $validated['status'] : null,
            hasName: $hasName,
            hasDescription: $hasDescription,
            hasStatus: $hasStatus,
        );
    }

    public function hasAnyField(): bool
    {
        return $this->hasName || $this->hasDescription || $this->hasStatus;
    }
}
