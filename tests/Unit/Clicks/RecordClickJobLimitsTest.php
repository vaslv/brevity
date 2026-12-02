<?php

namespace Tests\Unit\Clicks;

use App\Jobs\RecordClickJob;
use PHPUnit\Framework\TestCase;

/**
 * Explicit limits of click recording: a timeout under supervisor-1's 60 s
 * worker timeout and one backoff gap per retry.
 */
class RecordClickJobLimitsTest extends TestCase
{
    public function test_it_declares_its_timeout_and_backoff(): void
    {
        $job = new RecordClickJob('uuid', 1, 1, null, null, null);

        $this->assertSame(30, $job->timeout);
        $this->assertSame([5, 30], $job->backoff);
        $this->assertCount($job->tries - 1, $job->backoff);
    }
}
