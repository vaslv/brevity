<?php

namespace Tests\Feature\Regressions;

use App\Jobs\RecordClickJob;
use App\Models\Click;
use App\Models\Link;
use App\Models\Rule;
use App\Models\Service;
use App\Models\Url;
use App\Services\Links\Callbacks\CallbackDataRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Regression for r49: timestamps were stored shifted by the offset of APP_TIMEZONE. The
 * suite pins UTC, so these tests run the application and its database session in
 * Europe/Moscow, as production does, and check the stored instant in SQL. The API and the
 * partner callback keep speaking UTC.
 */
class AppZoneTimestampsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_click_stores_the_visit_instant_and_the_callback_renders_it_in_utc(): void
    {
        Queue::fake([RecordClickJob::class]);
        $code = $this->makeLink($this->makeService())->code;

        // 12:00 in Moscow is 09:00 UTC.
        $this->travelTo('2026-08-01 12:00:00');
        $this->get(static::SHORT_LINK_HOST.'/'.$code)->assertRedirect();
        Queue::assertPushed(RecordClickJob::class, function (RecordClickJob $job): bool {
            app()->call([$job, 'handle']);

            return true;
        });

        $this->assertStoredAt('clicks', 'created_at', '2026-08-01 09:00:00+00');
        $rendered = app(CallbackDataRenderer::class)->render(['at' => '{{click.created_at}}'], Click::query()->firstOrFail());
        $this->assertSame(['at' => '2026-08-01T09:00:00+00:00'], $rendered);
    }

    public function test_a_created_link_stores_the_instant_and_answers_in_utc(): void
    {
        $service = $this->makeService();

        $this->sendWithAbility($service, 'links:create', 'postJson', '/api/v1/links', [
            'valid_since' => '2026-08-01T00:00:00+00:00',
            'rules' => [['url' => 'https://example.com/x']],
        ])->assertCreated()->assertJsonPath('data.valid_since', '2026-08-01T00:00:00+00:00');

        $this->assertStoredAt('links', 'valid_since', '2026-08-01 00:00:00+00');
    }

    public function test_an_updated_link_stores_the_instant_and_answers_in_utc(): void
    {
        $service = $this->makeService();
        $code = $this->makeLink($service)->code;

        $this->sendWithAbility($service, 'links:update', 'patchJson', '/api/v1/links/'.$code, [
            'valid_until' => '2026-09-01T12:00:00+05:00',
        ])->assertOk()->assertJsonPath('data.valid_until', '2026-09-01T07:00:00+00:00');

        $this->assertStoredAt('links', 'valid_until', '2026-09-01 07:00:00+00');
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.timezone' => 'Europe/Moscow']);
        date_default_timezone_set('Europe/Moscow');
        // Inside the test transaction: rolled back with it.
        DB::statement("set time zone 'Europe/Moscow'");
    }

    protected function tearDown(): void
    {
        date_default_timezone_set('UTC');

        parent::tearDown();
    }

    private function assertStoredAt(string $table, string $column, string $instant): void
    {
        $this->assertTrue(
            DB::table($table)->whereRaw("{$column} = ?::timestamptz", [$instant])->exists(),
            "{$table}.{$column} does not hold {$instant}.",
        );
    }

    private function makeLink(Service $service): Link
    {
        $link = Link::query()->create(['service_id' => $service->id, 'forward_query' => false]);
        $link->update(['code' => fake()->unique()->bothify('????####')]);
        $url = Url::query()->create(['value' => 'https://target.example/dest']);
        Rule::query()->create(['link_id' => $link->id, 'url_id' => $url->id, 'priority' => 1]);

        return $link;
    }

    private function makeService(): Service
    {
        return Service::query()->create(['name' => 'Zone Service '.fake()->unique()->word()]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function sendWithAbility(Service $service, string $ability, string $method, string $uri, array $payload): TestResponse
    {
        $token = $service->createToken('test', [$ability])->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer '.$token)->{$method}($uri, $payload);
    }
}
