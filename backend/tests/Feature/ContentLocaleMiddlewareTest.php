<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class ContentLocaleMiddlewareTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();

        Route::middleware('api')->get('/api/__test/content-locale', function () {
            $ctx = \App\Support\ContentLocaleContext::fromContainer();

            return response()->json([
                'requested' => $ctx->requested,
                'resolved' => $ctx->resolved,
            ]);
        });
    }

    public function test_query_locale_wins_over_the_header(): void
    {
        $this->getJson('/api/__test/content-locale?locale=en', [
            'X-Content-Locale' => 'ar',
        ])
            ->assertOk()
            ->assertJsonPath('requested', 'en')
            ->assertJsonPath('resolved', 'en');
    }

    public function test_resolves_explicit_content_locale_header(): void
    {
        $this->getJson('/api/__test/content-locale', [
            'X-Content-Locale' => 'en',
        ])
            ->assertOk()
            ->assertJsonPath('requested', 'en')
            ->assertJsonPath('resolved', 'en');
    }

    public function test_defaults_to_deployment_language_without_header(): void
    {
        $this->getJson('/api/__test/content-locale')
            ->assertOk()
            ->assertJsonPath('requested', null)
            ->assertJsonPath('resolved', 'ar');
    }

    public function test_rejects_inactive_content_locale(): void
    {
        $this->getJson('/api/__test/content-locale', [
            'X-Content-Locale' => 'zz',
        ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_content_locale_does_not_leak_between_requests(): void
    {
        $this->getJson('/api/__test/content-locale', ['X-Content-Locale' => 'en'])
            ->assertJsonPath('resolved', 'en');

        $this->getJson('/api/__test/content-locale')
            ->assertJsonPath('resolved', 'ar')
            ->assertJsonPath('requested', null);
    }
}