<?php

namespace App\Models;

use App\Models\Relations\HasManyClicks;
use App\Models\Relations\HasManyRules;
use Database\Factories\UrlFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Url extends Model
{
    /** @use HasFactory<UrlFactory> */
    use HasFactory;

    use HasManyClicks;
    use HasManyRules;

    public const UPDATED_AT = null;

    public $timestamps = false;

    protected $fillable = [
        'value',
    ];
}
