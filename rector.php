<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\ValueObject\PhpVersion;

return RectorConfig::configure()
    ->withPaths(paths: [
        __DIR__ . '/src',
        __DIR__ . '/tests',
        __DIR__ . '/examples',
    ])
    # Example comments use hash syntax. The interface already declares the list type.
    ->withSkip(skip: [
        Rector\TypeDeclarationDocblocks\Rector\ClassMethod\AddReturnDocblockForCommonObjectDenominatorRector::class => [__DIR__ . "/examples/*"],
    ])
    ->withPhpSets(php83: true)
    ->withPhpVersion(phpVersion: PhpVersion::PHP_83)
    ->withBootstrapFiles(bootstrapFiles: [__DIR__ . '/vendor/autoload.php'])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        typeDeclarationDocblocks: true,
        phpunitCodeQuality: true,
        phpunitNarrowAsserts: true,
    );
