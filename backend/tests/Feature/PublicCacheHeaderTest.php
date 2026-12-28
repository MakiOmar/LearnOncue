<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class PublicCacheHeaderTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        Cache::flush();
    }

    public function test_guest_public_read_is_cacheable_and_missing_course_is_not(): void
    {
        $this->getJson('/api/public/home?locale=ar')
            ->assertOk()
            ->assertHeader('Cache-Control', 'public, s-maxage=60, stale-while-revalidate=30');

        $missing = $this->getJson('/api/courses/999999?locale=ar')->assertNotFound();
        $this->assertStringContainsString('no-store', (string) $missing->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', (string) $missing->headers->get('Cache-Control'));
    }

    public function test_locale_mismatch_and_authenticated_reads_stay_private(): void
    {
        $mismatch = $this->getJson('/api/public/home?locale=en', ['X-Content-Locale' => 'ar'])->assertOk();
        $this->assertStringContainsString('no-store', (string) $mismatch->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $mismatch->headers->get('Cache-Control'));

        Sanctum::actingAs($this->makeUser('student'));
        $authenticated = $this->getJson('/api/public/home?locale=ar')->assertOk();
        $this->assertStringContainsString('no-store', (string) $authenticated->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $authenticated->headers->get('Cache-Control'));
    }

    public function test_anonymous_authorization_header_does_not_bypass_public_cache(): void
    {
        $this->withHeader('Authorization', 'Bearer not-a-token')
            ->getJson('/api/languages?locale=ar')
            ->assertOk()
            ->assertHeader('Cache-Control', 'public, s-maxage=60, stale-while-revalidate=30');
    }

    public function test_warm_public_home_hit_skips_catalog_queries(): void
    {
        $this->getJson('/api/public/home?locale=ar')->assertOk();

        $this->expectsDatabaseQueryCount(0);
        $this->getJson('/api/public/home?locale=ar')->assertOk();
    }
}
