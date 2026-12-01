<?php

declare(strict_types=1);

namespace App\Features\Example\Services;

use App\Common\Exceptions\AppException;
use App\Common\Exceptions\NotFoundException;
use App\Features\Example\Dto\CreateExampleDto;
use App\Features\Example\Dto\ExampleResponseDto;
use App\Features\Example\Dto\UpdateExampleDto;
use App\Features\Example\Models\ExampleModel;

/**
 * Business logic and file-backed JSON persistence (with flock) for Example resources.
 */
final class ExampleService
{
    private readonly string $storagePath;

    public function __construct(?string $storagePath = null)
    {
        $this->storagePath = $storagePath ?? WRITEPATH . 'data' . DIRECTORY_SEPARATOR . 'examples.json';
    }

    /**
     * @return list<ExampleResponseDto>
     */
    public function list(): array
    {
        return $this->withLockedStore(false, static function (array $items): array {
            $dtos = array_map(
                static fn(ExampleModel $model): ExampleResponseDto => ExampleResponseDto::fromModel($model),
                $items,
            );

            return [$dtos, null];
        });
    }

    public function getById(string $id): ExampleResponseDto
    {
        return $this->withLockedStore(false, static function (array $items) use ($id): array {
            foreach ($items as $model) {
                if ($model->id === $id) {
                    return [ExampleResponseDto::fromModel($model), null];
                }
            }

            throw new NotFoundException(sprintf('Example with id "%s" not found', $id));
        });
    }

    public function create(CreateExampleDto $dto): ExampleResponseDto
    {
        return $this->withLockedStore(true, function (array $items) use ($dto): array {
            $now   = gmdate(DATE_ATOM);
            $model = new ExampleModel(
                id: $this->generateUuidV4(),
                name: $dto->name,
                description: $dto->description,
                status: $dto->status,
                createdAt: $now,
                updatedAt: $now,
            );

            $items[] = $model;

            return [ExampleResponseDto::fromModel($model), $items];
        });
    }

    public function update(string $id, UpdateExampleDto $dto): ExampleResponseDto
    {
        return $this->withLockedStore(true, static function (array $items) use ($id, $dto): array {
            foreach ($items as $index => $existing) {
                if ($existing->id !== $id) {
                    continue;
                }

                $updated = new ExampleModel(
                    id: $existing->id,
                    name: $dto->hasName && $dto->name !== null ? $dto->name : $existing->name,
                    description: $dto->hasDescription ? $dto->description : $existing->description,
                    status: $dto->hasStatus && $dto->status !== null ? $dto->status : $existing->status,
                    createdAt: $existing->createdAt,
                    updatedAt: gmdate(DATE_ATOM),
                );

                $items[$index] = $updated;

                return [ExampleResponseDto::fromModel($updated), $items];
            }

            throw new NotFoundException(sprintf('Example with id "%s" not found', $id));
        });
    }

    public function delete(string $id): void
    {
        $this->withLockedStore(true, static function (array $items) use ($id): array {
            foreach ($items as $index => $existing) {
                if ($existing->id !== $id) {
                    continue;
                }

                unset($items[$index]);

                return [null, array_values($items)];
            }

            throw new NotFoundException(sprintf('Example with id "%s" not found', $id));
        });
    }

    /**
     * @template T
     *
     * @param callable(list<ExampleModel>): array{0: T, 1: list<ExampleModel>|null} $callback
     *
     * @return T
     */
    private function withLockedStore(bool $write, callable $callback): mixed
    {
        $this->ensureStorageInitialized();

        $handle = fopen($this->storagePath, $write ? 'c+b' : 'rb');
        if ($handle === false) {
            throw new AppException('Unable to open Example data store', 500);
        }

        try {
            if (! flock($handle, $write ? LOCK_EX : LOCK_SH)) {
                throw new AppException('Unable to acquire lock on Example data store', 500);
            }

            $raw = stream_get_contents($handle);
            $items = $this->decodeModels($raw === false ? '' : $raw);

            [$result, $updatedItems] = $callback($items);

            if ($write && $updatedItems !== null) {
                $encoded = json_encode(
                    array_map(static fn(ExampleModel $m): array => $m->toArray(), $updatedItems),
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
                );

                rewind($handle);
                ftruncate($handle, 0);
                fwrite($handle, $encoded . PHP_EOL);
                fflush($handle);
            }

            return $result;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function ensureStorageInitialized(): void
    {
        $dir = dirname($this->storagePath);
        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new AppException('Unable to create storage directory', 500);
        }

        if (is_file($this->storagePath) && filesize($this->storagePath) > 0) {
            return;
        }

        $handle = fopen($this->storagePath, 'c+b');
        if ($handle === false) {
            throw new AppException('Unable to initialize Example data store', 500);
        }

        try {
            if (! flock($handle, LOCK_EX)) {
                throw new AppException('Unable to lock Example data store during initialization', 500);
            }

            $raw = stream_get_contents($handle);
            if ($raw === false || trim($raw) === '') {
                $seed = array_map(
                    static fn(ExampleModel $m): array => $m->toArray(),
                    $this->seedRecords(),
                );
                $encoded = json_encode($seed, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                rewind($handle);
                ftruncate($handle, 0);
                fwrite($handle, $encoded . PHP_EOL);
                fflush($handle);
            }
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @return list<ExampleModel>
     */
    private function decodeModels(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }

        $decoded = json_decode($trimmed, true);
        if (! is_array($decoded)) {
            return [];
        }

        $models = [];
        foreach ($decoded as $row) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $models[] = ExampleModel::fromArray($row);
            }
        }

        return $models;
    }

    /**
     * @return list<ExampleModel>
     */
    private function seedRecords(): array
    {
        $now = gmdate(DATE_ATOM);

        return [
            new ExampleModel(
                id: '550e8400-e29b-41d4-a716-446655440001',
                name: 'Order Processing Pipeline',
                description: 'Sample active workflow item persisted in JSON storage',
                status: 'active',
                createdAt: $now,
                updatedAt: $now,
            ),
            new ExampleModel(
                id: '550e8400-e29b-41d4-a716-446655440002',
                name: 'Legacy Webhook Adapter',
                description: 'Sample inactive item ready for PATCH or DELETE verification',
                status: 'inactive',
                createdAt: $now,
                updatedAt: $now,
            ),
        ];
    }

    private function generateUuidV4(): string
    {
        $bytes    = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
