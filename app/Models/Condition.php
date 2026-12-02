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
        return match ($this->type) {
            'time_before' => __('resources/condition.describe.time_before', [
                'datetime' => isset($this->data['before'])
                    ? Carbon::parse($this->data['before'])->isoFormat('D MMM YYYY, HH:mm')
                    : '—',
            ]),
            'after_date' => __('resources/condition.describe.after_date', [
                'datetime' => isset($this->data['after'])
                    ? Carbon::parse($this->data['after'])->isoFormat('D MMM YYYY, HH:mm')
                    : '—',
            ]),
            'query_param' => __('resources/condition.describe.query_param', [
                'key' => $this->data['key'] ?? '—',
                'value' => $this->data['value'] ?? '—',
            ]),
            'ip_address' => __('resources/condition.describe.ip_address', [
                'ip' => $this->data['ip'] ?? '—',
            ]),
            'device' => __('resources/condition.describe.device', [
                'device' => isset($this->data['device'])
                    ? __('resources/condition.device_types.'.$this->data['device'])
                    : '—',
            ]),
            'language' => __('resources/condition.describe.language', [
                'language' => isset($this->data['country']) && $this->data['country'] !== ''
                    ? ($this->data['language'] ?? '—').'-'.$this->data['country']
                    : ($this->data['language'] ?? '—'),
            ]),
            default => __('resources/condition.types.'.$this->type),
        };
    }
}
