<?php

namespace App\Models;

use App\Models\Relations\HasManyClicks;
use Database\Factories\ReferrerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Referrer extends Model
{
    /** @use HasFactory<ReferrerFactory> */
    use HasFactory;

    use HasManyClicks;

    public const UPDATED_AT = null;

    public $timestamps = false;

    protected $fillable = [
        'value',
    ];
}
