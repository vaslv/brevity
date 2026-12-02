<?php

declare(strict_types=1);

// A metric, not a gate: run `rector --dry-run`. Apply suggestions in batches
// per subsystem, only where tests cover the behaviour.

use Rector\Config\RectorConfig;
use RectorLaravel\Set\LaravelSetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
    ])
    // PHP sets follow the "php" constraint in composer.json, which matches the
    // production image, so suggestions never exceed what production runs.
    ->withPhpSets()
    ->withSets([
        LaravelSetList::LARAVEL_CODE_QUALITY,
        LaravelSetList::LARAVEL_COLLECTION,
    ]);
