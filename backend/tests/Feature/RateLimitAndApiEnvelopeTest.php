<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class RateLimitAndApiEnvelopeTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        Cache::flush();
    }

    public function test_login_is_throttled_per_email_and_ip(): void
    {
        config(['http-rate-limits.auth_per_minute' => 2]);

        $this->postJson('/api/auth/login', ['email' => 'a@example.com', 'password' => 'wrong'])
            ->assertStatus(401);
        $this->postJson('/api/auth/login', ['email' => 'a@example.com', 'password' => 'wrong'])
            ->assertStatus(401);

        $this->postJson('/api/auth/login', ['email' => 'a@example.com', 'password' => 'wrong'])
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('success', false);

        $this->postJson('/api/auth/login', ['email' => 'other@example.com', 'password' => 'wrong'])
            ->assertStatus(401);
    }

    public function test_writes_are_throttled_separately_from_reads(): void
    {
        config([
            'http-rate-limits.api_per_minute' => 20,
            'http-rate-limits.writes_per_minute' => 1,
        ]);
        $admin = $this->makeUser('admin', ['email' => 'write-admin@test.com']);
        Sanctum::actingAs($admin);

        $this->getJson('/api/auth/me')->assertOk();
        $this->postJson('/api/auth/logout')->assertOk();

        Sanctum::actingAs($admin);
        $this->postJson('/api/auth/logout')
            ->assertStatus(429)
            ->assertJsonPath('success', false);
        $this->getJson('/api/auth/me')->assertOk();
    }

    public function test_general_api_is_throttled_per_user(): void
    {
        config(['http-rate-limits.api_per_minute' => 2]);
        $admin = $this->makeUser('admin', ['email' => 'rate-admin@test.com']);
        Sanctum::actingAs($admin);

        $this->getJson('/api/auth/me')->assertOk();
        $this->getJson('/api/auth/me')->assertOk();
        $this->getJson('/api/auth/me')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('success', false);
    }

    public function test_missing_record_404_does_not_name_the_model(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/courses/999999');
        $response->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Resource not found');

        $this->assertStringNotContainsString('App\\Models', $response->getContent());
        $this->assertStringNotContainsString('Course', $response->json('message'));
    }

    public function test_unknown_route_uses_the_success_envelope(): void
    {
        $this->getJson('/api/nonexistent-endpoint')
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Route not found');
    }

    public function test_api_responses_include_security_headers(): void
    {
        $response = $this->getJson('/api/languages');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('X-Frame-Options', 'DENY');
        // X-Powered-By: PHPUnit uses PHP's built-in server/SAPI; live API may still send it via expose_php.
        // Verify on production with curl after deploy (see learnoncue-deploy smoke test).
    }

    public function test_per_page_is_capped(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->getJson('/api/users?per_page=1000')
            ->assertOk()
            ->assertJsonPath('data.per_page', 100);

        $this->getJson('/api/media?per_page=1000')
            ->assertOk()
            ->assertJsonPath('data.per_page', 100);
    }

    public function test_user_search_and_filters_hit_the_query(): void
    {
        $admin = $this->makeUser('admin', ['email' => 'search-admin@test.com']);
        for ($i = 0; $i < 16; $i++) {
            $this->makeUser('student', ['email' => "page-student-{$i}@test.com", 'name' => "Page Student {$i}"]);
        }
        $this->makeUser('teacher', [
            'email' => 'unique-needle@test.com',
            'name' => 'Needle Teacher',
        ]);

        Sanctum::actingAs($admin);

        $pageOne = $this->getJson('/api/users?page=1')->assertOk();
        $this->assertCount(15, $pageOne->json('data.data'));
        $this->assertGreaterThan(15, $pageOne->json('data.total'));

        $search = $this->getJson('/api/users?search=unique-needle')->assertOk();
        $this->assertSame(1, $search->json('data.total'));
        $this->assertSame('unique-needle@test.com', $search->json('data.data.0.email'));

        $teachers = $this->getJson('/api/users?role=teacher')->assertOk();
        $emails = collect($teachers->json('data.data'))->pluck('email');
        $this->assertTrue($emails->contains('unique-needle@test.com'));
        $this->assertFalse($emails->contains('page-student-0@test.com'));
    }

    public function test_instructor_role_is_rejected(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->postJson('/api/users', [
            'name' => 'Bad Role',
            'email' => 'instructor-role@test.com',
            'password' => 'password1',
            'role' => 'instructor',
        ])->assertStatus(422);
    }

    public function test_cors_preflight_advertises_max_age(): void
    {
        config(['cors.allowed_origins' => ['http://admin.test']]);

        $this->call('OPTIONS', '/api/languages', server: [
            'HTTP_ORIGIN' => 'http://admin.test',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])->assertNoContent()
            ->assertHeader('Access-Control-Max-Age', '3600');
    }
}
