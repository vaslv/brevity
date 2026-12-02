<?php

namespace App\Models;

use App\Models\Relations\BelongsToDomain;
use App\Models\Relations\BelongsToService;
use App\Models\Relations\HasManyClickCounters;
use App\Models\Relations\HasManyClicks;
use App\Models\Relations\HasManyRules;
use App\Services\Links\CodeStrategy\CodeGenerator;
use Database\Factories\LinkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use League\Uri\Uri;

class Link extends Model
{
    use BelongsToDomain;
    use BelongsToService;

    /** @use HasFactory<LinkFactory> */
    use HasFactory;

    use HasManyClickCounters;
    use HasManyClicks;
    use HasManyRules;
    use SoftDeletes;

    public const UPDATED_AT = null;

    protected $casts = [
        'forward_query' => 'boolean',
        'callback_data' => 'array',
        'valid_since' => 'datetime',
        'valid_until' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $fillable = [
        'service_id',
        'domain_id',
        'code',
        'title',
        'forward_query',
        'callback_data',
        'valid_since',
        'valid_until',
        'max_clicks',
    ];

    public static function findByCode(string $code): ?Link
    {
        return static::where('code', $code)->first();
    }

    public function getUrlAttribute(): string
    {
        $base = $this->domain->url ?? config()->string('app.url');

        return Uri::new($base)
            ->withPath('/'.$this->code)
            ->toString();
    }

    /**
     * Lifecycle check (docs/07-plans.md §4): alive only while valid_since is
     * not in the future, valid_until is not in the past, and the counter sum
     * (all clicks, bots included — decision 2026-07-12) stays below
     * max_clicks. The counter query runs only for limited links; async click
     * recording makes the limit slightly soft (bounded by queue lag).
     */
    public function isAlive(\DateTimeInterface $now): bool
    {
        if ($this->valid_since !== null && $this->valid_since->greaterThan($now)) {
            return false;
        }

        if ($this->valid_until !== null && $this->valid_until->lessThan($now)) {
            return false;
        }

        if ($this->max_clicks !== null
            && (int) $this->clickCounters()->sum('count') >= $this->max_clicks) {
            return false;
        }

        return true;
    }

    protected static function booted(): void
    {
        static::created(function (Link $link) {
            /** @var CodeGenerator $generator */
            $generator = app(CodeGenerator::class);

            $link->updateQuietly([
                'code' => $generator->generate($link),
            ]);
        });
    }
}
