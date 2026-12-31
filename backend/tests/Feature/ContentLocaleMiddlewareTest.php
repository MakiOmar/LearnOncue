<?php

namespace Tests\Feature;

use App\Models\SiteLanguage;
use App\Support\ActiveSiteLocales;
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

    public function test_settings_reject_an_inactive_english_locale(): void
    {
        $english = SiteLanguage::query()->where('code', 'en')->first();
        $this->assertNotNull($english);
        $english->update(['is_active' => false]);
        ActiveSiteLocales::flush();

        $this->getJson('/api/settings?locale=en')
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.content_locale.0', api_message('the_selected_content_locale_is_not_active'));

        $this->getJson('/api/languages')->assertOk();
        $this->getJson('/api/settings?locale=ar')->assertOk();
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