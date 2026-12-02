<?php

namespace App\Models;

use App\Models\Relations\HasManyClicks;
use Database\Factories\UserAgentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserAgent extends Model
{
    /** @use HasFactory<UserAgentFactory> */
    use HasFactory;

    use HasManyClicks;

    public const UPDATED_AT = null;

    public $timestamps = false;

    protected $casts = [
        'is_bot' => 'boolean',
    ];

    protected $fillable = [
        'value',
        'is_bot',
    ];
}
