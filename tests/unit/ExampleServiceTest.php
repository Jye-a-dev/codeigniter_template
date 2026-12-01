<?php

declare(strict_types=1);

use App\Common\Exceptions\NotFoundException;
use App\Features\Example\Dto\CreateExampleDto;
use App\Features\Example\Dto\UpdateExampleDto;
use App\Features\Example\Services\ExampleService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ExampleServiceTest extends CIUnitTestCase
{
    private string $tempFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ci4_examples_' . uniqid('', true) . '.json';
    }

    protected function tearDown(): void
    {
        if (is_file($this->tempFile)) {
            @unlink($this->tempFile);
        }
        parent::tearDown();
    }

    public function testCrudLifecycle(): void
    {
        $service = new ExampleService($this->tempFile);

        $seeded = $service->list();
        $this->assertCount(2, $seeded);

        $created = $service->create(new CreateExampleDto('Test Item', 'Created in PHPUnit', 'active'));
        $this->assertSame('Test Item', $created->name);
        $this->assertSame('active', $created->status);

        $fetched = $service->getById($created->id);
        $this->assertSame($created->id, $fetched->id);

        $updated = $service->update($created->id, new UpdateExampleDto(
            name: 'Updated Item',
            status: 'inactive',
            hasName: true,
            hasStatus: true,
        ));
        $this->assertSame('Updated Item', $updated->name);
        $this->assertSame('inactive', $updated->status);

        $service->delete($created->id);

        $this->expectException(NotFoundException::class);
        $service->getById($created->id);
    }
}
