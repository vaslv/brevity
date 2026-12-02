<?php

namespace App\Models;

use App\Models\Relations\BelongsToManyDomainGroups;
use App\Models\Relations\HasManyLinks;
use App\Services\Links\Domains\DomainName;
use Database\Factories\DomainFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use League\Uri\Uri;

class Domain extends Model
{
    use BelongsToManyDomainGroups;

    /** @use HasFactory<DomainFactory> */
    use HasFactory;

    use HasManyLinks;

    public const UPDATED_AT = null;

    public $timestamps = false;

    protected $appends = [
        'url',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    protected $fillable = [
        'value',
        'is_default',
    ];

    /**
     * The domain used when a link is created without an explicit domain.
     */
    public static function default(): ?self
    {
        return static::query()->where('is_default', true)->first();
    }

    public function getDisplayDomainAttribute(): string
    {
        return DomainName::toUnicode($this->value);
    }

    public function getUrlAttribute(): string
    {
        return Uri::new()
            ->withHost($this->value)
            ->withScheme('https')
            ->toString();
    }

    /**
     * Search ASCII fragments or a complete domain in either representation.
     * Unicode fragments are not equivalent to fragments of their Punycode.
     *
     * @param  Builder<Domain>  $query
     * @return Builder<Domain>
     */
    public function scopeMatchingName(Builder $query, string $search): Builder
    {
        $ascii = DomainName::tryToAscii($search);

        return $query->where(function (Builder $query) use ($search, $ascii): void {
            $query->where('value', 'ilike', '%'.trim($search).'%');

            if ($ascii !== null) {
                $query->orWhere('value', $ascii);
            }
        });
    }

    public function setValueAttribute(string $value): void
    {
        $this->attributes['value'] = DomainName::toAscii($value);
    }

    protected static function booted(): void
    {
        // Keep the single-default invariant at the application level: promoting
        // a domain demotes the previous default before this row is written, so
        // the partial unique index is never violated under normal use.
        static::saving(function (Domain $domain) {
            if ($domain->is_default && $domain->isDirty('is_default')) {
                static::query()
                    ->where('is_default', true)
                    ->when($domain->exists, fn ($query) => $query->whereKeyNot($domain->getKey()))
                    ->update(['is_default' => false]);
            }
        });
    }
}
