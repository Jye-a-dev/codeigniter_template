<?php

declare(strict_types=1);

namespace App\Features\Example\Dto;

use OpenApi\Attributes as OA;

/**
 * Validated DTO for creating an Example resource.
 */
#[OA\Schema(
    schema: 'CreateExampleDto',
    required: ['name'],
    properties: [
        new OA\Property(property: 'name', type: 'string', minLength: 2, maxLength: 120, example: 'Payment Gateway Integration'),
        new OA\Property(property: 'description', type: 'string', maxLength: 500, nullable: true, example: 'Handles webhook verification and retries'),
        new OA\Property(property: 'status', type: 'string', enum: ['active', 'inactive', 'archived'], default: 'active', example: 'active'),
    ],
)]
final readonly class CreateExampleDto
{
    public function __construct(
        public string $name,
        public ?string $description = null,
        public string $status = 'active',
    ) {}

    /**
     * @return array<string, string>
     */
    public static function rules(): array
    {
        return [
            'name'        => 'required|string|min_length[2]|max_length[120]',
            'description' => 'permit_empty|string|max_length[500]',
            'status'      => 'permit_empty|in_list[active,inactive,archived]',
        ];
    }

    /**
     * @param array<string, mixed> $validated
     */
    public static function fromValidated(array $validated): self
    {
        $rawDescription = $validated['description'] ?? null;
        $description    = is_string($rawDescription) && trim($rawDescription) !== ''
            ? trim($rawDescription)
            : null;

        $status = isset($validated['status']) && is_string($validated['status']) && $validated['status'] !== ''
            ? $validated['status']
            : 'active';

        return new self(
            name: trim((string) $validated['name']),
            description: $description,
            status: $status,
        );
    }
}
