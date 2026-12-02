<?php

namespace App\Models;

use App\Models\Relations\BelongsToLink;
use App\Models\Relations\BelongsToManyConditions;
use App\Models\Relations\BelongsToUrl;
use App\Models\Relations\HasManyVariants;
use Database\Factories\RuleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    use BelongsToLink;
    use BelongsToManyConditions;
    use BelongsToUrl;

    /** @use HasFactory<RuleFactory> */
    use HasFactory;

    use HasManyVariants;

    public const UPDATED_AT = null;

    protected $fillable = [
        'link_id',
        'url_id',
        'transition_mode',
        'priority',
    ];
}
