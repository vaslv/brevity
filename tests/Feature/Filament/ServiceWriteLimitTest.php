<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Services\Pages\EditService;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The administrator sets a service's API write limit on the edit page; an
 * empty field falls back to the default.
 */
class ServiceWriteLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_clearing_the_limit_restores_the_default(): void
    {
        $service = Service::query()->create(['name' => 'Svc', 'write_limit_per_minute' => 300]);

        Livewire::test(EditService::class, ['record' => $service->id])
            ->fillForm(['write_limit_per_minute' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(Service::DEFAULT_WRITE_LIMIT_PER_MINUTE, $service->refresh()->writeLimitPerMinute());
    }

    public function test_the_admin_sets_a_service_write_limit(): void
    {
        $service = Service::query()->create(['name' => 'Svc']);

        Livewire::test(EditService::class, ['record' => $service->id])
            ->fillForm(['write_limit_per_minute' => 300])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(300, $service->refresh()->writeLimitPerMinute());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::query()->create([
            'name' => 'Admin',
            'email' => 'admin'.fake()->unique()->randomNumber().'@example.test',
            'password' => 'password',
        ]));
    }
}
