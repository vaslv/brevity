<?php

namespace App\Models;

use Database\Factories\ConditionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Condition extends Model
{
    /** @use HasFactory<ConditionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public $timestamps = false;

    protected $casts = [
        'data' => 'array',
    ];

    protected $fillable = [
        'type',
        'data',
    ];

    public function describe(): string
    {
        $before = $this->dataString('before');
        $after = $this->dataString('after');
        $device = $this->dataString('device');
        $country = $this->dataString('country');
        $language = $this->dataString('language') ?? '—';

        return match ($this->type) {
            'time_before' => __('resources/condition.describe.time_before', [
                'datetime' => $before !== null ? Carbon::parse($before)->isoFormat('D MMM YYYY, HH:mm') : '—',
            ]),
            'after_date' => __('resources/condition.describe.after_date', [
                'datetime' => $after !== null ? Carbon::parse($after)->isoFormat('D MMM YYYY, HH:mm') : '—',
            ]),
            'query_param' => __('resources/condition.describe.query_param', [
                'key' => $this->dataString('key') ?? '—',
                'value' => $this->dataString('value') ?? '—',
            ]),
            'ip_address' => __('resources/condition.describe.ip_address', [
                'ip' => $this->dataString('ip') ?? '—',
            ]),
            'device' => __('resources/condition.describe.device', [
                'device' => $device !== null ? __('resources/condition.device_types.'.$device) : '—',
            ]),
            'language' => __('resources/condition.describe.language', [
                'language' => $country !== null ? $language.'-'.$country : $language,
            ]),
            default => __('resources/condition.types.'.$this->type),
        };
    }

    /**
     * A string field of the condition data; an absent, empty or non-string value is null.
     */
    private function dataString(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
