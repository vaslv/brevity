<?php

namespace App\Models;

use App\Models\Relations\BelongsToLink;
use Illuminate\Database\Eloquent\Model;

/**
 * Slotted pre-aggregated click counter (docs/07-plans.md §3): a link's click
 * total is the SUM of `count` over its slots. Rows change only inside the
 * click-recording transaction or via clicks:rebuild-counters.
 */
class LinkClickCounter extends Model
{
    use BelongsToLink;

    public $timestamps = false;

    protected $casts = [
        'is_bot' => 'boolean',
    ];

    protected $fillable = [
        'link_id',
        'is_bot',
        'slot',
        'count',
    ];
}
