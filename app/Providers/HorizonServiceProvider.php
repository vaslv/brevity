<?php

namespace App\Providers;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();

        // Horizon::routeSmsNotificationsTo('15556667777');
        // Horizon::routeMailNotificationsTo('example@example.com');
        // Horizon::routeSlackNotificationsTo('slack-webhook-url', '#channel');
    }

    /**
     * Register the Horizon gate.
     *
     * This gate determines who can access Horizon in non-local environments.
     */
    protected function gate(): void
    {
        // Delegate to the same access rule as the admin panel so Horizon (which
        // exposes queue payloads and failed-job traces) stays in lock-step with
        // panel access. Today every User can access the panel; if a future
        // users.is_admin flag gates canAccessPanel(), it gates Horizon too.
        Gate::define('viewHorizon', function (?User $user = null): bool {
            $panel = Filament::getPanel('main');

            return $panel !== null && ($user?->canAccessPanel($panel) ?? false);
        });
    }
}
