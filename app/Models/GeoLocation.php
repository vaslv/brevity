<?php

namespace App\Models;

use App\Models\Relations\HasManyClicks;
use Database\Factories\GeoLocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeoLocation extends Model
{
    /** @use HasFactory<GeoLocationFactory> */
    use HasFactory;

    use HasManyClicks;

    public const UPDATED_AT = null;

    public $timestamps = false;

    /**
     * Mirror the DB defaults so a tuple created via Eloquent without region/city
     * carries '' (never null — the columns are NOT NULL) before it is persisted.
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'region' => '',
        'city' => '',
    ];

    protected $fillable = [
        'country_code',
        'region',
        'city',
        'latitude',
        'longitude',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
}
