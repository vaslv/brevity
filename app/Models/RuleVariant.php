<?php

namespace App\Models;

use App\Models\Relations\BelongsToUrl;
use Database\Factories\RuleVariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A weighted target within a rule's A/B split (GAP-04). A rule with no variants
 * uses its own url_id; with variants the target is chosen by weight.
 */
class RuleVariant extends Model
{
    use BelongsToUrl;

    /** @use HasFactory<RuleVariantFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'rule_id',
        'url_id',
        'weight',
        'label',
    ];
}
