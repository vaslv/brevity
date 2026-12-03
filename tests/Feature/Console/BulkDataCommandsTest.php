<?php

namespace Tests\Feature\Console;

use App\Models\Click;
use App\Models\GeoLocation;
use App\Models\IpAddress;
use App\Models\Link;
use App\Models\LinkClickCounter;
use App\Models\UserAgent;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Bulk data commands only report what they would change unless --execute is
 * given, and --limit bounds how many rows a run changes.
 */
class BulkDataCommandsTest extends TestCase
{
    use RefreshDatabase;

    private const CRAWLER_UA = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

    /**
     * Each case: the command, a setup that returns a snapshot of the rows the
     * command would change, and the expected dry-run report.
     *
     * @return array<string, array{string, Closure(self): Closure(): mixed, string}>
     */
    public static function commands(): array
    {
        return [
            'ips:prune' => ['ips:prune', fn (self $test): Closure => $test->oldClickWithIp(), 'Would detach IPs from 1 click(s)'],
            'clicks:prune' => ['clicks:prune --link=pruned1', fn (self $test): Closure => $test->linkWithClicks('pruned1', 1), 'Would delete 1 click(s) of link pruned1.'],
            'clicks:rebuild-counters' => ['clicks:rebuild-counters', fn (self $test): Closure => $test->staleCounters(), 'Would replace 1 counter row(s) with 1.'],
            'geo:backfill-coordinates' => ['geo:backfill-coordinates', fn (self $test): Closure => $test->locationWithoutCoordinates(), 'Would backfill coordinates for 1 geo location(s).'],
            'geo:locate-clicks' => ['geo:locate-clicks', fn (self $test): Closure => $test->unlocatedClick(), 'Would try to locate 1 click(s).'],
            'user-agents:detect-bots' => ['user-agents:detect-bots', fn (self $test): Closure => $test->unflaggedCrawlers(1), 'Would change 1 flag(s).'],
        ];
    }

    public function linkWithClicks(string $code, int $clicks): Closure
    {
        $link = Link::factory()->create();
        $link->update(['code' => $code]);
        Click::factory()->count($clicks)->create(['link_id' => $link->id]);
        LinkClickCounter::query()->create(['link_id' => $link->id, 'is_bot' => false, 'slot' => 1, 'count' => $clicks]);

        return fn (): array => [
            Click::query()->where('link_id', $link->id)->pluck('id')->all(),
            LinkClickCounter::query()->where('link_id', $link->id)->get(['is_bot', 'slot', 'count'])->toArray(),
        ];
    }

    public function locationWithoutCoordinates(): Closure
    {
        config(['geo.database_path' => base_path('tests/Fixtures/geo/GeoIP2-City-Test.mmdb')]);
        $location = GeoLocation::factory()->create([
            'country_code' => 'GB', 'region' => 'England', 'city' => 'London', 'latitude' => null, 'longitude' => null,
        ]);
        $ip = IpAddress::query()->create(['value' => '81.2.69.142']);
        Click::factory()->create(['geo_location_id' => $location->id, 'ip_address_id' => $ip->id]);

        return fn (): array => GeoLocation::query()->get(['id', 'latitude', 'longitude'])->toArray();
    }

    public function oldClickWithIp(): Closure
    {
        config()->set('tracking.ip_retention_days', 90);
        $ip = IpAddress::query()->create(['value' => fake()->unique()->ipv4()]);
        $click = Click::factory()->create(['ip_address_id' => $ip->id]);
        Click::query()->whereKey($click->id)->update(['created_at' => now()->subDays(91)]);

        return fn (): array => [
            Click::query()->orderBy('id')->pluck('ip_address_id')->all(),
            IpAddress::query()->orderBy('id')->pluck('id')->all(),
        ];
    }

    public function staleCounters(): Closure
    {
        $link = Link::factory()->create();
        Click::factory()->create(['link_id' => $link->id]);
        LinkClickCounter::query()->create(['link_id' => $link->id, 'is_bot' => false, 'slot' => 1, 'count' => 5]);

        return fn (): array => LinkClickCounter::query()->get(['link_id', 'is_bot', 'slot', 'count'])->toArray();
    }

    public function test_a_limit_that_is_not_a_whole_number_is_rejected(): void
    {
        $this->expectExceptionMessage('The --limit option must be a whole number');

        $this->artisan('ips:prune --limit=-1');
    }

    public function test_clicks_prune_limit_deletes_the_oldest_clicks_and_recounts(): void
    {
        $this->linkWithClicks('pruned1', 3);
        $link = Link::query()->where('code', 'pruned1')->sole();
        $newest = Click::query()->where('link_id', $link->id)->max('id');

        $this->artisan('clicks:prune --execute --limit=2 --link=pruned1')
            ->expectsOutputToContain('Deleted 2 click(s)')
            ->assertSuccessful();

        $this->assertSame([$newest], Click::query()->where('link_id', $link->id)->pluck('id')->all());
        $this->assertSame(1, (int) LinkClickCounter::query()->where('link_id', $link->id)->sum('count'));
    }

    public function test_detect_bots_limit_bounds_the_flags_changed(): void
    {
        $this->unflaggedCrawlers(3);

        $this->artisan('user-agents:detect-bots --execute --limit=2')
            ->expectsOutputToContain('2 flag(s) changed')
            ->assertSuccessful();

        $this->assertSame(2, UserAgent::query()->where('is_bot', true)->count());
    }

    public function test_ips_prune_limit_bounds_each_step(): void
    {
        $this->oldClickWithIp();
        $this->oldClickWithIp();

        $this->artisan('ips:prune --execute --limit=1')
            ->expectsOutputToContain('Detached IPs from 1 click(s); deleted 1 orphaned IP row(s).')
            ->assertSuccessful();

        $this->assertSame(1, Click::query()->whereNotNull('ip_address_id')->count());
        $this->assertSame(1, IpAddress::query()->count());
    }

    /**
     * @param  Closure(self): Closure(): mixed  $arrange
     */
    #[DataProvider('commands')]
    public function test_it_changes_nothing_without_execute(string $command, Closure $arrange, string $report): void
    {
        $snapshot = $arrange($this);
        $before = $snapshot();

        $this->artisan($command)
            ->expectsOutputToContain($report)
            ->expectsOutputToContain('Pass --execute to apply.')
            ->assertSuccessful();

        $this->assertEquals($before, $snapshot());
    }

    public function unflaggedCrawlers(int $count): Closure
    {
        foreach (range(1, $count) as $index) {
            UserAgent::factory()->create(['value' => self::CRAWLER_UA.' '.$index, 'is_bot' => false]);
        }

        return fn (): array => UserAgent::query()->orderBy('id')->pluck('is_bot')->all();
    }

    public function unlocatedClick(): Closure
    {
        config(['geo.database_path' => base_path('tests/Fixtures/geo/GeoIP2-City-Test.mmdb')]);
        $ip = IpAddress::query()->create(['value' => '81.2.69.142']);
        Click::factory()->create(['ip_address_id' => $ip->id]);

        return fn (): array => [
            Click::query()->pluck('geo_location_id')->all(),
            GeoLocation::query()->count(),
        ];
    }
}
