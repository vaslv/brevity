<?php

namespace App\Models;

use App\Models\Relations\BelongsToClick;
use App\Models\Relations\BelongsToService;
use App\Services\Links\Callbacks\CallbackStatus;
use Database\Factories\CallbackFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Callback extends Model
{
    use BelongsToClick;
    use BelongsToService;

    /** @use HasFactory<CallbackFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $casts = [
        'data' => 'array',
        'last_attempt_at' => 'datetime',
        'status' => CallbackStatus::class,
    ];

    protected $fillable = [
        'service_id',
        'click_id',
        'data',
        'response_code',
        'response_body',
        'status',
        'attempts',
        'last_attempt_at',
    ];
}
