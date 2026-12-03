<?php

use App\Console\Commands\RedispatchStaleCallbacks;
use Illuminate\Support\Facades\Schedule;
use Laravel\Horizon\Console\SnapshotCommand;

// Every task holds an overlap lock that expires later than the task can run.
// Tasks that write data or call out also run on one server only, report to a
// Sentry cron monitor and, when they can take longer than a few seconds, run
// in the background so the rest of the minute is not delayed.

Schedule::call(function () {
    @touch('/tmp/healthy');
})->name('heartbeat')->everyTenSeconds()->withoutOverlapping(1);

Schedule::command(SnapshotCommand::class)->everyFiveMinutes()->withoutOverlapping(10);

Schedule::command(RedispatchStaleCallbacks::class)
    ->everyThirtyMinutes()
    ->withoutOverlapping(60)
    ->onOneServer()
    ->runInBackground()
    ->sentryMonitor('callbacks-redispatch', maxRuntime: 30);

Schedule::command('sanctum:prune-expired --hours=24')
    ->daily()
    ->withoutOverlapping(60)
    ->onOneServer()
    ->sentryMonitor('sanctum-prune-expired', maxRuntime: 30);

// IP retention (decision 2026-07-11): detach IPs from old clicks and drop
// orphaned ip_addresses rows.
Schedule::command('ips:prune --execute')
    ->daily()
    ->withoutOverlapping(360)
    ->onOneServer()
    ->runInBackground()
    ->sentryMonitor('ips-prune', maxRuntime: 240);
