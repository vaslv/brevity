<?php

namespace Tests\Feature\Console;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use ReflectionProperty;
use Tests\TestCase;

/**
 * The guards of the scheduled tasks: every task has an overlap lock that
 * outlives its run; tasks that write data or call out also run on one server,
 * report to a Sentry cron monitor and, when they can run long, run in the
 * background.
 */
class ScheduleGuardsTest extends TestCase
{
    public function test_every_task_carries_its_guards(): void
    {
        $expected = [
            'heartbeat' => ['expires' => 1, 'oneServer' => false, 'background' => false, 'monitored' => false],
            'horizon:snapshot' => ['expires' => 10, 'oneServer' => false, 'background' => false, 'monitored' => false],
            'callbacks:redispatch-stale' => ['expires' => 60, 'oneServer' => true, 'background' => true, 'monitored' => true],
            'sanctum:prune-expired' => ['expires' => 60, 'oneServer' => true, 'background' => false, 'monitored' => true],
            'ips:prune' => ['expires' => 360, 'oneServer' => true, 'background' => true, 'monitored' => true],
            // Scheduled by vaslv/horizon-signals. The heartbeat has no monitor of
            // its own: its jobs check in from the queues.
            'horizon-signals:heartbeat' => ['expires' => 5, 'oneServer' => true, 'background' => false, 'monitored' => false],
            'horizon-signals:check-failed-jobs' => ['expires' => 10, 'oneServer' => true, 'background' => false, 'monitored' => true],
            'queue:prune-failed' => ['expires' => 30, 'oneServer' => true, 'background' => false, 'monitored' => true],
        ];

        $actual = [];

        foreach ($this->app->make(Schedule::class)->events() as $event) {
            $actual[$this->taskName($event)] = [
                'expires' => $event->withoutOverlapping ? $event->expiresAt : null,
                'oneServer' => $event->onOneServer,
                'background' => $event->runInBackground,
                'monitored' => $this->beforeCallbackCount($event) > 0,
            ];
        }

        ksort($expected);
        ksort($actual);

        $this->assertSame($expected, $actual);
    }

    /**
     * sentryMonitor() registers its check-in as a before callback; no scheduled
     * task adds another one.
     */
    private function beforeCallbackCount(Event $event): int
    {
        $callbacks = (new ReflectionProperty(Event::class, 'beforeCallbacks'))->getValue($event);

        return is_array($callbacks) ? count($callbacks) : 0;
    }

    private function taskName(Event $event): string
    {
        if ($event->command === null) {
            return (string) $event->description;
        }

        preg_match("/artisan'?\\s+'?([\\w:-]+)/", $event->command, $matches);

        return $matches[1] ?? $event->command;
    }
}
