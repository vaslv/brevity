<?php

namespace App\Services\Links\Conditions;

use App\Models\Condition;

interface ConditionHandler
{
    public function matches(Condition $condition, ConditionContext $context): bool;

    /**
     * @return array<string, mixed>
     */
    /**
     * @return array<string, array<mixed>|string>
     */
    public static function rules(): array;

    public static function type(): string;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function validate(array $data): array;
}
