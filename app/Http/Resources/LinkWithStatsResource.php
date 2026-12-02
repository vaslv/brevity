<?php

namespace App\Http\Resources;

use App\Models\LinkClickCounter;
use Illuminate\Http\Request;

/**
 * The POST-response shape plus a click summary from the slot counters
 * (docs/03-api.md §5.1). Expects `clickCounters` to be eager-loaded.
 */
class LinkWithStatsResource extends LinkResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $counters = $this->resource->clickCounters;
        $total = $counters->reduce(fn (int $sum, LinkClickCounter $counter): int => $sum + $counter->count, 0);
        $bots = $counters->where('is_bot', true)->reduce(fn (int $sum, LinkClickCounter $counter): int => $sum + $counter->count, 0);

        return array_merge(parent::toArray($request), [
            'clicks' => [
                'total' => $total,
                'non_bots' => $total - $bots,
            ],
        ]);
    }
}
