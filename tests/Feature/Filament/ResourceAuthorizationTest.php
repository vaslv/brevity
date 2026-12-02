<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Callbacks\CallbackResource;
use App\Filament\Resources\Clicks\ClickResource;
use App\Filament\Resources\Conditions\ConditionResource;
use App\Filament\Resources\DomainGroups\DomainGroupResource;
use App\Filament\Resources\Domains\DomainResource;
use App\Filament\Resources\IpAddresses\IpAddressResource;
use App\Filament\Resources\Links\LinkResource;
use App\Filament\Resources\Links\Pages\EditLink;
use App\Filament\Resources\Referrers\ReferrerResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Settings\SettingResource;
use App\Filament\Resources\Urls\UrlResource;
use App\Filament\Resources\UserAgents\UserAgentResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Callback;
use App\Models\Click;
use App\Models\Condition;
use App\Models\Domain;
use App\Models\DomainGroup;
use App\Models\IpAddress;
use App\Models\Link;
use App\Models\Referrer;
use App\Models\Service;
use App\Models\Url;
use App\Models\User;
use App\Models\UserAgent;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Vaslv\LaravelSettings\Models\Setting;

/**
 * Every resource has a policy. A panel user reaches every page the resource
 * declares; a guest reaches none. The declared page sets are the read-only
 * restrictions: the policies grant every ability, so a page that is not
 * declared must stay undeclared.
 */
class ResourceAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<resource>, list<string>, callable(): Model}>
     */
    public static function resources(): array
    {
        return [
            'callbacks' => [CallbackResource::class, ['index', 'view'], fn (): Model => Callback::factory()->create()],
            'clicks' => [ClickResource::class, ['index', 'view'], fn (): Model => Click::factory()->create()],
            'conditions' => [ConditionResource::class, ['index', 'create', 'view'], fn (): Model => Condition::factory()->create()],
            'domain groups' => [DomainGroupResource::class, ['index', 'create', 'view', 'edit'], fn (): Model => DomainGroup::factory()->create()],
            'domains' => [DomainResource::class, ['index', 'create', 'view'], fn (): Model => Domain::factory()->create()],
            'ip addresses' => [IpAddressResource::class, ['index', 'view'], fn (): Model => IpAddress::factory()->create()],
            'links' => [LinkResource::class, ['index', 'create', 'view', 'edit'], fn (): Model => Link::factory()->create()],
            'referrers' => [ReferrerResource::class, ['index', 'view'], fn (): Model => Referrer::factory()->create()],
            'services' => [ServiceResource::class, ['index', 'create', 'view', 'edit'], fn (): Model => Service::factory()->create()],
            'settings' => [SettingResource::class, ['index', 'create', 'edit'], fn (): Model => Setting::query()->create([
                'key' => 'site_name',
                'type' => 'string',
                'value' => 'Brevity',
            ])],
            'urls' => [UrlResource::class, ['index', 'create', 'view'], fn (): Model => Url::factory()->create()],
            'user agents' => [UserAgentResource::class, ['index', 'view'], fn (): Model => UserAgent::factory()->create()],
            'users' => [UserResource::class, ['index', 'create', 'view', 'edit'], fn (): Model => User::query()->create([
                'name' => 'Other',
                'email' => 'other@example.test',
                'password' => 'password',
            ])],
        ];
    }

    /**
     * @param  class-string<resource>  $resource
     * @param  list<string>  $pages
     * @param  callable(): Model  $makeRecord
     */
    #[DataProvider('resources')]
    public function test_a_guest_reaches_no_page(string $resource, array $pages, callable $makeRecord): void
    {
        $record = $makeRecord();

        foreach ($pages as $page) {
            $this->get($this->pageUrl($resource, $page, $record))->assertRedirect(Filament::getPanel('main')->getLoginUrl());
        }
    }

    public function test_a_link_still_cannot_be_force_deleted(): void
    {
        $this->actingAs($this->admin());
        $link = Link::factory()->create();
        $link->delete();

        Livewire::test(EditLink::class, ['record' => $link->getRouteKey()])
            ->assertActionDoesNotExist('forceDelete');
    }

    /**
     * @param  class-string<resource>  $resource
     * @param  list<string>  $pages
     * @param  callable(): Model  $makeRecord
     */
    #[DataProvider('resources')]
    public function test_a_panel_user_reaches_every_declared_page(string $resource, array $pages, callable $makeRecord): void
    {
        $this->actingAs($this->admin());
        $record = $makeRecord();

        $this->assertSame($pages, array_keys($resource::getPages()));

        foreach ($pages as $page) {
            $this->get($this->pageUrl($resource, $page, $record))->assertOk();
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('main');
    }

    private function admin(): User
    {
        return User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
        ]);
    }

    /**
     * @param  class-string<resource>  $resource
     */
    private function pageUrl(string $resource, string $page, Model $record): string
    {
        return in_array($page, ['index', 'create'], true)
            ? $resource::getUrl($page)
            : $resource::getUrl($page, ['record' => $record]);
    }
}
