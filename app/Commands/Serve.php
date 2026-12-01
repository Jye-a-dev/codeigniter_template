<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\Commands\Server\Serve as BaseServe;

/**
 * Extends CodeIgniter's `spark serve` so dynamic `-d extension=intl`
 * passed to the parent CLI process is preserved for the built-in web server.
 */
final class Serve extends BaseServe
{
    protected function buildServeCommand(string $php, string $host, int $port, string $docroot, string $rewrite): string
    {
        $command = parent::buildServeCommand($php, $host, $port, $docroot, $rewrite);

        if ($this->shouldForwardIntlFlag()) {
            $escapedPhp = escapeshellarg($php);

            return preg_replace(
                '/^' . preg_quote($escapedPhp, '/') . '/',
                $escapedPhp . ' -d extension=intl',
                $command,
                1,
            ) ?? $command;
        }

        return $command;
    }

    private function shouldForwardIntlFlag(): bool
    {
        if (getenv('CI_PHP_ENABLE_INTL') === '1') {
            return true;
        }

        if (! extension_loaded('intl')) {
            return false;
        }

        $iniPath = php_ini_loaded_file();
        if ($iniPath === false || ! is_file($iniPath)) {
            return false;
        }

        $iniContent = @file_get_contents($iniPath);
        if ($iniContent === false) {
            return false;
        }

        return preg_match('/^\s*extension\s*=\s*["\']?(?:php_)?intl(?:\.dll|\.so)?["\']?/mi', $iniContent) !== 1;
    }
}
