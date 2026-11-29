<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxiesTest extends TestCase
{
    private const CADDY_SUBNET = '100.64.0.0/24';

    public function test_forwarded_client_ip_is_ignored_from_a_private_address_outside_the_subnet(): void
    {
        $this->trustProxiesFromConfig(self::CADDY_SUBNET);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeader('X-Forwarded-For', '203.0.113.9')
            ->get('/_test/client-ip')
            ->assertOk()
            ->assertContent('10.0.0.5');
    }

    public function test_forwarded_client_ip_is_used_from_the_configured_proxy_subnet(): void
    {
        $this->trustProxiesFromConfig(self::CADDY_SUBNET);

        $this->withServerVariables(['REMOTE_ADDR' => '100.64.0.1'])
            ->withHeader('X-Forwarded-For', '203.0.113.9')
            ->get('/_test/client-ip')
            ->assertOk()
            ->assertContent('203.0.113.9');
    }

    public function test_no_proxy_is_trusted_without_configuration(): void
    {
        $this->trustProxiesFromConfig(null);

        $this->withServerVariables(['REMOTE_ADDR' => '172.31.250.1'])
            ->withHeader('X-Forwarded-For', '203.0.113.9')
            ->get('/_test/client-ip')
            ->assertOk()
            ->assertContent('172.31.250.1');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_test/client-ip', fn (Request $request): string => (string) $request->ip());
    }

    /**
     * Production caches its configuration, so the value must be honoured
     * when it exists only in config, never read from the environment.
     */
    private function trustProxiesFromConfig(?string $proxies): void
    {
        config(['app.trusted_proxies' => $proxies]);

        $this->app->getProvider(AppServiceProvider::class)?->boot();
    }
}
