<?php

declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    ->in([
        __DIR__ . '/app/Commands',
        __DIR__ . '/app/Common',
        __DIR__ . '/app/Controllers',
        __DIR__ . '/app/Features',
        __DIR__ . '/app/Filters',
        __DIR__ . '/tests',
    ])
    ->append([
        __DIR__ . '/app/Config/App.php',
        __DIR__ . '/app/Config/Events.php',
        __DIR__ . '/app/Config/Exceptions.php',
        __DIR__ . '/app/Config/Filters.php',
        __DIR__ . '/app/Config/Routes.php',
        __DIR__ . '/app/Config/Services.php',
        __DIR__ . '/.php-cs-fixer.dist.php',
    ]);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PER-CS2.0'               => true,
        'declare_strict_types'     => true,
        'ordered_imports'          => ['sort_algorithm' => 'alpha'],
        'no_unused_imports'        => true,
        'strict_param'             => true,
        'single_quote'             => true,
        'trailing_comma_in_multiline' => true,
    ])
    ->setFinder($finder);
