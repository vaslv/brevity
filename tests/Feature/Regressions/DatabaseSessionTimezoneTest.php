<?php

namespace Tests\Feature\Regressions;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Eloquent writes timestamps as wall-clock time of the application zone without an offset,
 * and PostgreSQL reads such a literal in the zone of the session. With APP_TIMEZONE set and
 * the session left at the server default (UTC), every timestamp the application wrote was
 * stored that many hours later than it happened. Both connections now take the session zone
 * from APP_TIMEZONE.
 */
class DatabaseSessionTimezoneTest extends TestCase
{
    public function test_wall_clock_time_of_the_app_zone_is_stored_as_the_same_instant(): void
    {
        $connections = $this->databaseConfigWithAppTimezone('Asia/Tokyo')['connections'];

        foreach (['pgsql', 'shared'] as $name) {
            Config::set('database.connections.session_zone_probe', $connections[$name]);
            DB::purge('session_zone_probe');

            // 12:00 in Tokyo (UTC+9), written as Eloquent writes it: no offset.
            $stored = DB::connection('session_zone_probe')->selectOne(
                "select ?::timestamptz = '2026-07-01 03:00:00+00'::timestamptz as same_instant",
                ['2026-07-01 12:00:00'],
            );

            $this->assertTrue($stored->same_instant, "Connection {$name} misreads app wall-clock time.");
        }
    }

    protected function tearDown(): void
    {
        DB::purge('session_zone_probe');

        parent::tearDown();
    }

    /**
     * Re-evaluate config/database.php with APP_TIMEZONE forced to $timezone, then restore the
     * original environment.
     *
     * @return array<string, mixed>
     */
    private function databaseConfigWithAppTimezone(string $timezone): array
    {
        $original = [$_ENV['APP_TIMEZONE'] ?? null, $_SERVER['APP_TIMEZONE'] ?? null, getenv('APP_TIMEZONE')];

        try {
            $_ENV['APP_TIMEZONE'] = $_SERVER['APP_TIMEZONE'] = $timezone;
            putenv("APP_TIMEZONE={$timezone}");

            return require base_path('config/database.php');
        } finally {
            [$env, $server, $putenv] = $original;
            if ($env === null) {
                unset($_ENV['APP_TIMEZONE']);
            } else {
                $_ENV['APP_TIMEZONE'] = $env;
            }
            if ($server === null) {
                unset($_SERVER['APP_TIMEZONE']);
            } else {
                $_SERVER['APP_TIMEZONE'] = $server;
            }
            putenv($putenv === false ? 'APP_TIMEZONE' : "APP_TIMEZONE={$putenv}");
        }
    }
}
