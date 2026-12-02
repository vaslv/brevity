<?php

namespace App\Providers;

use App\Services\Links\Conditions\AfterDateConditionHandler;
use App\Services\Links\Conditions\ConditionHandler;
use App\Services\Links\Conditions\ConditionRegistry;
use App\Services\Links\Conditions\DeviceConditionHandler;
use App\Services\Links\Conditions\IpAddressConditionHandler;
use App\Services\Links\Conditions\LanguageConditionHandler;
use App\Services\Links\Conditions\QueryParamConditionHandler;
use App\Services\Links\Conditions\TimeBeforeConditionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use LogicException;

class ConditionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([
            TimeBeforeConditionHandler::class,
            AfterDateConditionHandler::class,
            QueryParamConditionHandler::class,
            IpAddressConditionHandler::class,
            DeviceConditionHandler::class,
            LanguageConditionHandler::class,
        ], 'condition.handler');

        $this->app->singleton(ConditionRegistry::class, function (Application $app): ConditionRegistry {
            $handlers = [];

            foreach ($app->tagged('condition.handler') as $handler) {
                $handlers[] = $handler instanceof ConditionHandler
                    ? $handler
                    : throw new LogicException(get_debug_type($handler).' is tagged condition.handler but is not a ConditionHandler.');
            }

            return new ConditionRegistry($handlers);
        });
    }
}
