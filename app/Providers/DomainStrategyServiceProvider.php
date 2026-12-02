<?php

namespace App\Providers;

use App\Services\Links\Domains\DomainStrategyRegistry;
use App\Services\Links\Domains\Strategies\ColdestDomainStrategy;
use App\Services\Links\Domains\Strategies\DomainSelectionStrategyHandler;
use App\Services\Links\Domains\Strategies\RandomDomainStrategy;
use App\Services\Links\Domains\Strategies\RoundRobinDomainStrategy;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use LogicException;

class DomainStrategyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Add a strategy by implementing DomainSelectionStrategyHandler and
        // tagging it here — the registry picks it up automatically.
        $this->app->tag([
            RandomDomainStrategy::class,
            RoundRobinDomainStrategy::class,
            ColdestDomainStrategy::class,
        ], 'domain.strategy');

        $this->app->singleton(DomainStrategyRegistry::class, function (Application $app): DomainStrategyRegistry {
            $handlers = [];

            foreach ($app->tagged('domain.strategy') as $handler) {
                $handlers[] = $handler instanceof DomainSelectionStrategyHandler
                    ? $handler
                    : throw new LogicException(get_debug_type($handler).' is tagged domain.strategy but is not a DomainSelectionStrategyHandler.');
            }

            return new DomainStrategyRegistry($handlers);
        });
    }
}
