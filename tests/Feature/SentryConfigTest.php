<?php

namespace Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Sentry\Options;
use Sentry\State\HubInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

/**
 * The Sentry client is built with the options config/sentry.php pins: no
 * tracing, profiling or queue job transactions (standards 5.4), no personal
 * data, expected client errors ignored and no DSN in tests.
 */
class SentryConfigTest extends TestCase
{
    public function test_expected_client_errors_are_ignored(): void
    {
        $this->assertSame([
            NotFoundHttpException::class,
            ModelNotFoundException::class,
            ValidationException::class,
            AuthorizationException::class,
            AccessDeniedHttpException::class,
        ], $this->sentryOptions()->getIgnoreExceptions());
    }

    public function test_the_client_runs_with_the_pinned_options(): void
    {
        $options = $this->sentryOptions();

        $this->assertNull($options->getDsn());
        $this->assertSame(0.0, $options->getTracesSampleRate());
        $this->assertSame(0.0, $options->getProfilesSampleRate());
        $this->assertFalse(config('sentry.tracing.queue_job_transactions'));
        $this->assertFalse($options->shouldSendDefaultPii());
    }

    private function sentryOptions(): Options
    {
        $client = $this->app->make(HubInterface::class)->getClient();

        $this->assertNotNull($client);

        return $client->getOptions();
    }
}
