<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Cache;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class TrustedProxyRateLimitTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    public function test_clients_behind_a_trusted_proxy_get_separate_public_buckets(): void
    {
        $this->seedWorld();
        Cache::flush();
        config([
            'trusted-proxies.at' => '10.0.0.1',
            'http-rate-limits.public_per_minute' => 1,
        ]);
        TrustProxies::at(['10.0.0.1']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.10'])
            ->getJson('/api/public/home')
            ->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.10'])
            ->getJson('/api/public/home')
            ->assertStatus(429);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.20'])
            ->getJson('/api/public/home')
            ->assertOk();
    }
}
