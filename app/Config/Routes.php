<?php

declare(strict_types=1);

use App\Common\Config\EnvValidator;
use App\Common\Swagger\SwaggerController;
use App\Features\Example\Controllers\ExampleController;
use App\Features\Example\Controllers\HealthController;
use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$apiPrefix   = trim(EnvValidator::getApiPrefix(), '/');
$swaggerPath = trim(EnvValidator::getSwaggerPath(), '/');

$routes->get('/', static fn(): \CodeIgniter\HTTP\RedirectResponse => redirect()->to('/' . $swaggerPath));

$routes->get($swaggerPath, [SwaggerController::class, 'ui']);
$routes->get($swaggerPath . '-json', [SwaggerController::class, 'json']);

$routes->group($apiPrefix, ['filter' => 'ratelimit'], static function (RouteCollection $routes): void {
    $routes->get('health', [HealthController::class, 'index']);

    $routes->group('examples', static function (RouteCollection $routes): void {
        $routes->get('/', [ExampleController::class, 'index']);
        $routes->get('(:segment)', [ExampleController::class, 'show']);
        $routes->post('/', [ExampleController::class, 'create']);
        $routes->patch('(:segment)', [ExampleController::class, 'update']);
        $routes->delete('(:segment)', [ExampleController::class, 'delete']);
    });
});
