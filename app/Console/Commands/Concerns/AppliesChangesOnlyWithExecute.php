<?php

namespace App\Console\Commands\Concerns;

/**
 * Bulk data commands only report what they would change unless --execute is
 * given. The command's signature declares the option.
 */
trait AppliesChangesOnlyWithExecute
{
    protected function executes(): bool
    {
        return $this->option('execute') === true;
    }

    protected function reportDryRun(string $wouldChange): void
    {
        $this->info("[dry-run] {$wouldChange}");
        $this->warn('Nothing changed. Pass --execute to apply.');
    }
}
