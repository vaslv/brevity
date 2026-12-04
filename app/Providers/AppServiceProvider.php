<?php

namespace App\Providers;

use App\Models\Service;
use App\Policies\PersonalAccessTokenPolicy;
use App\Policies\SettingPolicy;
use App\Services\Links\Clicks\BotDetector;
use App\Services\Links\Clicks\DeviceDetectorBotDetector;
use App\Services\Links\Conditions\DeviceDetectorDeviceTypeDetector;
use App\Services\Links\Conditions\DeviceTypeDetector;
use App\Services\Links\Geo\GeoLocator;
use App\Services\Links\Geo\MaxMindGeoLocator;
use App\Support\TrustedProxies;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Vaslv\LaravelSettings\Models\Setting;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Models of packages are outside the App\Models → App\Policies discovery.
        Gate::policy(Setting::class, SettingPolicy::class);
        Gate::policy(PersonalAccessToken::class, PersonalAccessTokenPolicy::class);

        // Lazy loading, silently discarded attributes and missing attributes
        // throw everywhere but production, so tests catch them.
        Model::shouldBeStrict(! $this->app->isProduction());

        if (app()->environment('production')) {
            URL::forceScheme('https');

            // Fail fast on a misconfigured queue: Horizon only drains the redis
            // queue, so any other connection silently loses clicks and callbacks.
            $queueConnection = config('queue.default');

            if ($queueConnection !== 'redis') {
                throw new \RuntimeException(sprintf(
                    'In production QUEUE_CONNECTION must be "redis"; Horizon does not process the "%s" queue.',
                    is_string($queueConnection) ? $queueConnection : get_debug_type($queueConnection),
                ));
            }
        }

        // Trust X-Forwarded-* only from the proxies in config (r37): trusting a
        // wider range lets a neighbour forge the click IP ({{click.ip}} in
        // callbacks) and bypass the per-IP rate limits. Read from config, not
        // env(), so a cached configuration keeps the value.
        $trustedProxies = config('app.trusted_proxies');
        TrustProxies::at(TrustedProxies::parse(is_string($trustedProxies) ? $trustedProxies : null));

        FilamentTimezone::set(function (): ?string {
            $tz = request()->cookie('tz');

            return is_string($tz) && in_array($tz, timezone_identifiers_list(), true)
                ? $tz
                : null;
        });

        RateLimiter::for('link-resolve', function (Request $request) {
            return [
                // DoS protection: 120 requests per minute per IP across all codes
                Limit::perMinute(120)->by($request->ip()),
                // Click inflation: 8 requests per minute per IP per link code
                Limit::perMinute(8)->by($request->ip().':'.$request->route('code')),
            ];
        });

        // Storage-amplification protection for the authenticated create-link API:
        // each call can persist a link plus up to 50 rules and condition/url rows,
        // so cap it per owning service (the token's tokenable). A service may
        // set its own budget; the rest get the default.
        RateLimiter::for('api-links', function (Request $request) {
            $service = $request->user();

            return $service instanceof Service
                ? Limit::perMinute($service->writeLimitPerMinute())->by('service:'.$service->id)
                : Limit::perMinute(Service::DEFAULT_WRITE_LIMIT_PER_MINUTE)->by('ip:'.$request->ip());
        });

        // Read-only catalog endpoints (domains, domain groups): cheap, but still
        // capped per owning service in its own bucket so it never competes with
        // the create-link limit.
        RateLimiter::for('api-read', function (Request $request) {
            $service = $request->user();

            return Limit::perMinute(120)->by(
                $service ? 'service:'.$service->id : 'ip:'.$request->ip()
            );
        });
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(BotDetector::class, DeviceDetectorBotDetector::class);
        $this->app->singleton(DeviceTypeDetector::class, DeviceDetectorDeviceTypeDetector::class);
        $this->app->singleton(GeoLocator::class, MaxMindGeoLocator::class);
    }
}
