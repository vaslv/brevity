<?php

declare(strict_types=1);
use Illuminate\Filesystem\Filesystem;

require __DIR__.'/../vendor/autoload.php';

/*
 * Every test process gets its own storage directory, so a test that deletes
 * storage_path() cannot reach the files of the project.
 */
(static function (): void {
    $processId = getmypid();
    $storage = sys_get_temp_dir().'/laravel-tests-'.$processId.'-'.bin2hex(random_bytes(4));

    foreach (['app/private', 'app/public', 'framework/cache/data', 'framework/sessions', 'framework/testing', 'framework/views', 'logs'] as $directory) {
        mkdir($storage.'/'.$directory, 0755, true);
    }

    $_ENV['LARAVEL_STORAGE_PATH'] = $_SERVER['LARAVEL_STORAGE_PATH'] = $storage;

    register_shutdown_function(static function () use ($processId, $storage): void {
        // A forked child inherits this function but does not own the directory.
        if (getmypid() === $processId) {
            (new Filesystem)->deleteDirectory($storage);
        }
    });
})();
