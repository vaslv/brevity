<?php

namespace App\Models;

use App\Models\Relations\BelongsToGeoLocation;
use App\Models\Relations\BelongsToIpAddress;
use App\Models\Relations\BelongsToLink;
use App\Models\Relations\BelongsToReferrer;
use App\Models\Relations\BelongsToRuleVariant;
use App\Models\Relations\BelongsToService;
use App\Models\Relations\BelongsToUrl;
use App\Models\Relations\BelongsToUserAgent;
use App\Models\Relations\HasManyCallbacks;
use Database\Factories\ClickFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Click extends Model
{
    use BelongsToGeoLocation;
    use BelongsToIpAddress;
    use BelongsToLink;
    use BelongsToReferrer;
    use BelongsToRuleVariant;
    use BelongsToService;
    use BelongsToUrl;
    use BelongsToUserAgent;

    /** @use HasFactory<ClickFactory> */
    use HasFactory;

    use HasManyCallbacks;

    public const UPDATED_AT = null;

    protected $fillable = [
        'uuid',
        'service_id',
        'link_id',
        'url_id',
        'referrer_id',
        'user_agent_id',
        'ip_address_id',
        'rule_variant_id',
        'geo_location_id',
        'visited_query',
        // Set explicitly to the visit instant captured at redirect time, not the
        // async job's run time (r43). Clicks are only ever created server-side by
        // ClickRecorder, so this carries no mass-assignment surface.
        'created_at',
    ];
}
