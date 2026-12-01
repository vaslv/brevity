<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Version
    |--------------------------------------------------------------------------
    |
    | The git tag is the only source of truth. CI passes it into the image
    | build as the APP_VERSION build argument, and the Dockerfile bakes it in
    | as an environment variable — .dockerignore keeps .git out of the image,
    | so that is the only channel a running container has.
    |
    | env() is called HERE, inside the config file, not at runtime: under
    | `php artisan config:cache` Laravel does not load .env at all, and a
    | runtime env() would return null silently and only in production.
    |
    | Null outside a built image on purpose — an empty build argument counts
    | as absent too. That is what lets the resolver chain in
    | config/filament-app-version.php fall through to the commit SHA from
    | .git, which is the useful answer during development.
    |
    */

    'version' => env('APP_VERSION') ?: null,

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Technical Host
    |--------------------------------------------------------------------------
    |
    | The single hostname that serves the admin panel, API and Horizon, and
    | which never resolves a short code (see App\Http\Middleware\EnsureShortLinkHost).
    | Every other host in APP_HOST is a short-link domain only — those subsystems
    | 404 there (see App\Http\Middleware\EnsureTechnicalHost). Defaults to the host
    | of APP_URL; override with APP_TECHNICAL_HOST only if they should differ.
    |
    */

    'technical_host' => env('APP_TECHNICAL_HOST', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),

    /*
    |--------------------------------------------------------------------------
    | Private Host
    |--------------------------------------------------------------------------
    |
    | An optional second name of the technical host for a private plain-HTTP
    | entrance that other services of the same organisation call. It serves the
    | admin panel, API and Horizon like the technical host and never resolves a
    | short code. It is not part of APP_HOST: no public certificate is issued
    | for it and `domains:sync` ignores it.
    |
    */

    'private_host' => env('APP_PRIVATE_HOST'),

    /*
    |--------------------------------------------------------------------------
    | Application Hosts
    |--------------------------------------------------------------------------
    |
    | Every hostname served by the app (the technical host plus the short-link
    | domains), parsed from the comma-separated APP_HOST. The `domains:sync`
    | command seeds the short-link hosts (all but technical_host) into the DB.
    |
    */

    'hosts' => array_values(array_filter(
        array_map('trim', explode(',', (string) env('APP_HOST', ''))),
        static fn (string $host): bool => $host !== '',
    )),

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Addresses or CIDRs whose X-Forwarded-* headers are trusted, comma-separated
    | (see App\Support\TrustedProxies). In production this is the subnet of the
    | network the application Caddy shares with the app. Empty trusts no proxy.
    |
    */

    'trusted_proxies' => env('TRUSTED_PROXIES'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The database
    | session uses the same zone (config/database.php): timestamps are
    | written as wall-clock time in this zone without an offset.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'Europe/Moscow'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
