<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class StorageIsolationTest extends TestCase
{
    public function test_storage_is_outside_the_project(): void
    {
        $this->assertStringStartsWith(sys_get_temp_dir().'/laravel-tests-', storage_path());
        $this->assertStringStartsWith(storage_path(), (string) config('view.compiled'));
        $this->assertStringStartsWith(storage_path(), (string) config('filesystems.disks.local.root'));
    }
}
