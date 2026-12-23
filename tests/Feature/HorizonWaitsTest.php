<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Every queue of the Horizon supervisors has its own positive threshold in
 * horizon.waits: 0 would switch the long wait signal off, and a missing value
 * would silently fall back to the default of Horizon.
 */
class HorizonWaitsTest extends TestCase
{
    public function test_every_queue_has_a_wait_threshold(): void
    {
        $expected = [];

        foreach (config()->array('horizon.defaults') as $supervisor) {
            foreach ($supervisor['queue'] as $queue) {
                $expected[] = $supervisor['connection'].':'.$queue;
            }
        }

        $waits = config()->array('horizon.waits');

        $this->assertNotEmpty($expected);
        $this->assertEqualsCanonicalizing($expected, array_keys($waits));

        foreach ($waits as $queue => $seconds) {
            $this->assertGreaterThan(0, $seconds, $queue);
        }
    }
}
