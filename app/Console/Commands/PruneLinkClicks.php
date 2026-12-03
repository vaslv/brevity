<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\AppliesChangesOnlyWithExecute;
use App\Console\Commands\Concerns\BoundsRowsWithLimit;
use App\Models\Click;
use App\Models\Link;
use App\Models\LinkClickCounter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('clicks:prune {--link= : Code of the link whose clicks are deleted} {--execute : Apply the changes; without it the command only reports them} {--limit=0 : Delete at most this many clicks, oldest first (0 = all)}')]
#[Description('Delete the clicks of one link (GDPR requests, scanner junk — TRK-06). Callbacks cascade; the link\'s counters are reset or recounted in the same transaction.')]
class PruneLinkClicks extends Command
{
    use AppliesChangesOnlyWithExecute;
    use BoundsRowsWithLimit;

    public function handle(): int
    {
        $limit = $this->rowLimit();
        $code = $this->option('link');
        $code = is_string($code) ? $code : '';

        if ($code === '') {
            $this->warn('Pass --link=<code>; nothing to do.');

            return self::FAILURE;
        }

        $link = Link::withTrashed()->where('code', $code)->first();

        if ($link === null) {
            $this->error("Link with code \"{$code}\" not found.");

            return self::FAILURE;
        }

        if (! $this->executes()) {
            $clicks = $this->withinLimit(Click::query()->where('link_id', $link->id)->count());
            $this->reportDryRun("Would delete {$clicks} click(s) of link {$code}.");

            return self::SUCCESS;
        }

        // One transaction: clicks (callbacks cascade via FK) and the counter
        // rows change together — the invariant "counters change only in the
        // click transaction or a rebuild" holds. Deliberate trade-off: a link
        // with millions of clicks would hold row locks and bloat WAL for the
        // duration — acceptable for a manual GDPR/cleanup one-off; --limit
        // splits it into several runs.
        $deleted = DB::transaction(function () use ($link, $limit): int {
            if ($limit === 0) {
                $deleted = Click::query()->where('link_id', $link->id)->toBase()->delete();
                LinkClickCounter::query()->where('link_id', $link->id)->delete();

                return $deleted;
            }

            $deleted = Click::query()
                ->whereIn('id', Click::query()->where('link_id', $link->id)->orderBy('id')->limit($limit)->select('id'))
                ->toBase()
                ->delete();
            $this->recountCounters($link->id);

            return $deleted;
        });

        $this->info("Deleted {$deleted} click(s) of link {$code} (callbacks cascaded, counters updated).");

        return self::SUCCESS;
    }

    /**
     * Replaces the link's counters with a count of its remaining clicks, the
     * way clicks:rebuild-counters does for every link.
     */
    private function recountCounters(int $linkId): void
    {
        LinkClickCounter::query()->where('link_id', $linkId)->delete();

        DB::insert(<<<'SQL'
            insert into link_click_counters (link_id, is_bot, slot, count)
            select
                clicks.link_id,
                coalesce(user_agents.is_bot, false),
                1,
                count(*)
            from clicks
            left join user_agents on user_agents.id = clicks.user_agent_id
            where clicks.link_id = ?
            group by clicks.link_id, coalesce(user_agents.is_bot, false)
            SQL, [$linkId]);
    }
}
