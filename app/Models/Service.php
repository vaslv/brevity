<?php

namespace App\Models;

use App\Models\Relations\HasManyCallbacks;
use App\Models\Relations\HasManyClicks;
use App\Models\Relations\HasManyLinks;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

class Service extends Model
{
    use HasApiTokens;

    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    use HasManyCallbacks;
    use HasManyClicks;
    use HasManyLinks;

    /**
     * API write budget (link creation and updates) per minute when the service
     * sets none.
     */
    public const DEFAULT_WRITE_LIMIT_PER_MINUTE = 120;

    public const UPDATED_AT = null;

    public $timestamps = false;

    protected $fillable = [
        'name',
        'callback_url',
        'write_limit_per_minute',
    ];

    public function writeLimitPerMinute(): int
    {
        return $this->write_limit_per_minute ?? self::DEFAULT_WRITE_LIMIT_PER_MINUTE;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'write_limit_per_minute' => 'integer',
        ];
    }
}
