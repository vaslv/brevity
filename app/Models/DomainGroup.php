<?php

namespace App\Models;

use App\Models\Relations\BelongsToManyDomains;
use Database\Factories\DomainGroupFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DomainGroup extends Model
{
    use BelongsToManyDomains;

    /** @use HasFactory<DomainGroupFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
    ];

    /**
     * Normalise the code to lower case so the API's exact-match `code` lookups
     * (the ?group= filter and domain_group) are never tripped up by casing.
     *
     * @return Attribute<string, string|null>
     */
    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value === null ? null : Str::lower($value),
        );
    }
}
