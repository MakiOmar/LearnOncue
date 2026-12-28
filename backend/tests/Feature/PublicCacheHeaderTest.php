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

    public function test_guest_read_without_query_locale_is_private_even_with_header(): void
    {
        $headerOnly = $this->getJson('/api/courses?per_page=11', ['X-Content-Locale' => 'en'])->assertOk();
        $this->assertStringContainsString('private', (string) $headerOnly->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $headerOnly->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', (string) $headerOnly->headers->get('Cache-Control'));

        $subjects = $this->getJson('/api/subjects', ['X-Content-Locale' => 'en'])->assertOk();
        $this->assertStringContainsString('private', (string) $subjects->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $subjects->headers->get('Cache-Control'));

        $withQuery = $this->getJson('/api/courses?per_page=11&locale=en', ['X-Content-Locale' => 'en'])->assertOk();
        $withQuery->assertHeader('Cache-Control', 'public, s-maxage=60, stale-while-revalidate=30');
        $this->assertStringContainsString('X-Content-Locale', (string) $withQuery->headers->get('Vary'));
    }

    public function test_unallowlisted_query_keys_stay_private(): void
    {
        $response = $this->getJson('/api/courses?locale=ar&instructor_id=1')->assertOk();
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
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
