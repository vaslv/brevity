<?php

namespace App\Console\Commands\Concerns;

use Symfony\Component\Console\Exception\InvalidOptionException;

/**
 * --limit bounds how many rows one run of a bulk data command changes. The
 * command's signature declares the option.
 */
trait BoundsRowsWithLimit
{
    /**
     * The --limit option: rows to change at most, 0 for no limit.
     */
    protected function rowLimit(): int
    {
        $value = $this->option('limit');

        if (! is_string($value) || preg_match('/^\d+$/', $value) !== 1) {
            throw new InvalidOptionException('The --limit option must be a whole number, 0 for no limit.');
        }

        return (int) $value;
    }

    /**
     * The rows a run may change: the count, capped by --limit.
     */
    protected function withinLimit(int $count): int
    {
        $limit = $this->rowLimit();

        return $limit > 0 ? min($count, $limit) : $count;
    }
}
