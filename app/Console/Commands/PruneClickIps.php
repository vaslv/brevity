<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\AppliesChangesOnlyWithExecute;
use App\Console\Commands\Concerns\BoundsRowsWithLimit;
use App\Models\Click;
use App\Models\IpAddress;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

#[Signature('ips:prune {--execute : Apply the changes; without it the command only reports them} {--limit=0 : Change at most this many rows in each step (0 = all)}')]
#[Description('IP retention (decision 2026-07-11): detach IPs from clicks older than the configured retention and delete orphaned ip_addresses rows.')]
class PruneClickIps extends Command
{
    use AppliesChangesOnlyWithExecute;
    use BoundsRowsWithLimit;

    private const BATCH = 10_000;

    public function handle(): int
    {
        $limit = $this->rowLimit();
        $cutoff = now()->subDays(config()->integer('tracking.ip_retention_days'));

        if (! $this->executes()) {
            $clicks = $this->withinLimit($this->expiredClicks($cutoff)->count());
            $orphans = $this->withinLimit($this->orphanedIps()->count());
            $this->reportDryRun("Would detach IPs from {$clicks} click(s) and delete {$orphans} IP row(s) orphaned now (the detach orphans more).");

            return self::SUCCESS;
        }

        $lock = Cache::lock('ips:prune', 3600);

        if (! $lock->get()) {
            $this->warn('Another ips:prune run is in progress; aborting.');

            return self::FAILURE;
        }

        try {
            // Batched UPDATEs: one huge UPDATE over a years-old clicks table
            // would hold locks and bloat WAL; each batch commits on its own
            // (partial progress is fine — the command is idempotent).
            $detached = $this->inBatches($limit, fn (int $batch): int => $this->expiredClicks($cutoff)
                ->limit($batch)
                ->update(['ip_address_id' => null]));

            // Orphaned dictionary rows carry the actual personal data — the
            // whole point of the retention policy. Known transient race: a
            // concurrent click may have SELECTed this ip id but not yet
            // INSERTed; its FK then fails, the job retries and the resolver
            // recreates the row — no data is lost (accepted, see review).
            $deleted = $this->inBatches($limit, fn (int $batch): int => $this->orphanedIps()
                ->limit($batch)
                ->toBase()
                ->delete());

            $this->info("Detached IPs from {$detached} click(s); deleted {$deleted} orphaned IP row(s).");
        } finally {
            $lock->release();
        }

        return self::SUCCESS;
    }

    /**
     * @return Builder<Click>
     */
    private function expiredClicks(Carbon $cutoff): Builder
    {
        return Click::query()
            ->whereNotNull('ip_address_id')
            ->where('created_at', '<', $cutoff);
    }

    /**
     * Runs a batched step until it changes nothing or reaches the limit.
     *
     * @param  callable(int): int  $step  changes at most the given rows, returns how many it changed
     */
    private function inBatches(int $limit, callable $step): int
    {
        $changed = 0;

        do {
            $batch = $limit > 0 ? min(self::BATCH, $limit - $changed) : self::BATCH;

            if ($batch <= 0) {
                break;
            }

            $affected = $step($batch);
            $changed += $affected;
        } while ($affected > 0);

        return $changed;
    }

    /**
     * @return Builder<IpAddress>
     */
    private function orphanedIps(): Builder
    {
        return IpAddress::query()
            ->whereNotExists(fn (QueryBuilder $query) => $query
                ->selectRaw('1')
                ->from('clicks')
                ->whereColumn('clicks.ip_address_id', 'ip_addresses.id'));
    }
}
