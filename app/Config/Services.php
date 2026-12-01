<?php

declare(strict_types=1);

namespace Config;

use App\Common\Validation\DtoValidator;
use App\Features\Example\Services\ExampleService;
use CodeIgniter\Config\BaseService;

/**
 * Application service container bindings.
 */
class Services extends BaseService
{
    public static function dtoValidator(bool $getShared = true): DtoValidator
    {
        if ($getShared) {
            /** @var DtoValidator $instance */
            $instance = static::getSharedInstance('dtoValidator');

            return $instance;
        }

        return new DtoValidator(static::validation());
    }

    public static function exampleService(bool $getShared = true): ExampleService
    {
        if ($getShared) {
            /** @var ExampleService $instance */
            $instance = static::getSharedInstance('exampleService');

            return $instance;
        }

        return new ExampleService();
    }
}
