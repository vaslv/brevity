<?php

namespace Tests\Feature\Clicks\Geo;

use App\Jobs\UpdateGeoDatabaseJob;
use App\Services\Links\Geo\GeoDatabaseDownloader;
use ReflectionClassConstant;
use Tests\TestCase;

/**
 * Stage 4 (review 2026-07-13, r22): the geo download does an HTTP fetch of a
 * ~50 MB archive plus extraction, which can outlast supervisor-1's 60s worker
 * timeout. The job pins its own timeout so the worker is not SIGKILLed mid-run
 * — a kill skips the finally that releases the download lock (wedged for its
 * 1800s TTL) and never runs recordOutcome, so the failure backoff never
 * engages. The whole chain stays under the 120 s Horizon gets to stop during a
 * deploy.
 */
class UpdateGeoDatabaseJobTest extends TestCase
{
    public function test_a_failed_run_is_retried_once_after_ten_minutes(): void
    {
        $job = new UpdateGeoDatabaseJob;

        $this->assertSame(2, $job->tries);
        $this->assertSame(600, $job->backoff);
    }

    public function test_it_pins_a_timeout_between_the_http_fetch_and_the_deploy_stop_grace(): void
    {
        $httpTimeout = (new ReflectionClassConstant(GeoDatabaseDownloader::class, 'DOWNLOAD_TIMEOUT_SECONDS'))->getValue();
        $timeout = (new UpdateGeoDatabaseJob)->timeout;
        $supervisorTimeout = config()->integer('horizon.defaults.supervisor-geo.timeout');

        // Above the HTTP timeout so a slow-but-progressing download still has
        // room to extract, strictly below its own supervisor's worker timeout so
        // the worker alarm (not a force-kill) bounds it, and the supervisor
        // below the 120 s deploy stop grace so an in-flight download finishes.
        $this->assertGreaterThan($httpTimeout, $timeout);
        $this->assertLessThan($supervisorTimeout, $timeout);
        $this->assertLessThan(120, $supervisorTimeout);
    }

    public function test_it_runs_on_the_dedicated_geo_queue(): void
    {
        // Keeps the long-running download off the click-recording pool.
        $this->assertSame('geo', (new UpdateGeoDatabaseJob)->queue);
    }
}
