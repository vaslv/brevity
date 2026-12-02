<?php

namespace App\Services\Links\Conditions;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

abstract class AbstractConditionHandler implements ConditionHandler
{
    /**
     * @return array<string, array<mixed>|string>
     */
    public static function rules(): array
    {
        return [];
    }

    public static function type(): string
    {
        return Str::of(static::class)
            ->classBasename()
            ->before('ConditionHandler')
            ->snake();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function validate(array $data): array
    {
        $validator = Validator::make($data, static::rules());

        return $validator->validate();
    }
}
