<?php

declare(strict_types=1);

namespace App\Common\Config;

use RuntimeException;

/**
 * Validates required environment variables on application boot (fail-fast).
 */
final class EnvValidator
{
    private const ALLOWED_ENVIRONMENTS = ['development', 'testing', 'production'];

    private static bool $validated = false;

    public static function validate(bool $force = false): void
    {
        if (self::$validated && ! $force) {
            return;
        }

        $errors = [];

        $ciEnv = self::readEnv('CI_ENVIRONMENT');
        if ($ciEnv === null || ! in_array($ciEnv, self::ALLOWED_ENVIRONMENTS, true)) {
            $errors[] = 'CI_ENVIRONMENT must be one of: ' . implode(', ', self::ALLOWED_ENVIRONMENTS);
        }

        $rawPort = self::readEnv('PORT', '3000') ?? '3000';
        $port    = filter_var($rawPort, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65535],
        ]);
        if ($port === false) {
            $errors[] = sprintf('PORT must be an integer between 1 and 65535 (got "%s")', $rawPort);
        }

        $appUrl = self::readEnv('APP_URL');
        if ($appUrl === null || filter_var($appUrl, FILTER_VALIDATE_URL) === false) {
            $errors[] = 'APP_URL must be a valid URL (e.g. http://localhost:3000)';
        }

        $apiPrefix = self::readEnv('API_PREFIX');
        if ($apiPrefix === null || ! str_starts_with($apiPrefix, '/')) {
            $errors[] = 'API_PREFIX is required and must start with "/" (e.g. /api)';
        }

        $swaggerPath = self::readEnv('SWAGGER_PATH');
        if ($swaggerPath === null || ! str_starts_with($swaggerPath, '/')) {
            $errors[] = 'SWAGGER_PATH is required and must start with "/" (e.g. /docs)';
        }

        $corsOrigin = self::readEnv('CORS_ORIGIN');
        if ($corsOrigin === null || $corsOrigin === '') {
            $errors[] = 'CORS_ORIGIN is required (e.g. * or https://example.com)';
        }

        foreach (['RATE_LIMIT_MAX' => '60', 'RATE_LIMIT_WINDOW' => '60'] as $key => $default) {
            $raw   = self::readEnv($key, $default) ?? $default;
            $valid = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($valid === false) {
                $errors[] = sprintf('%s must be a positive integer (got "%s")', $key, $raw);
            }
        }

        if ($errors !== []) {
            throw new RuntimeException(
                "Environment configuration validation failed:\n - " . implode("\n - ", $errors)
            );
        }

        self::$validated = true;
    }

    public static function getPort(): int
    {
        return (int) (self::readEnv('PORT', '3000') ?? '3000');
    }

    public static function getAppUrl(): string
    {
        return rtrim(self::readEnv('APP_URL', 'http://localhost:3000') ?? 'http://localhost:3000', '/');
    }

    public static function getApiPrefix(): string
    {
        return '/' . trim(self::readEnv('API_PREFIX', '/api') ?? '/api', '/');
    }

    public static function getSwaggerPath(): string
    {
        return '/' . trim(self::readEnv('SWAGGER_PATH', '/docs') ?? '/docs', '/');
    }

    public static function getCorsOrigin(): string
    {
        return self::readEnv('CORS_ORIGIN', '*') ?? '*';
    }

    public static function getRateLimitMax(): int
    {
        return (int) (self::readEnv('RATE_LIMIT_MAX', '60') ?? '60');
    }

    public static function getRateLimitWindow(): int
    {
        return (int) (self::readEnv('RATE_LIMIT_WINDOW', '60') ?? '60');
    }

    private static function readEnv(string $key, ?string $default = null): ?string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false) {
            return $default;
        }

        $trimmed = trim(is_scalar($value) ? (string) $value : '');

        return $trimmed === '' ? $default : $trimmed;
    }
}
