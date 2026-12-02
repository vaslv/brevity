<?php

namespace App\Providers;

use Hashids\Hashids;
use Illuminate\Support\ServiceProvider;

class HashidsServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(Hashids::class, fn (): Hashids => new Hashids(
            config()->string('hashids.salt'),
            config()->integer('hashids.length'),
            config()->string('hashids.alphabet'),
        ));
    }
}
