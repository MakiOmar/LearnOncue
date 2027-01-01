<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class FaviconSettingsTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    public function test_favicon_url_round_trips_on_public_settings(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->putJson('/api/settings', [
            'favicon_url' => 'https://cdn.example.test/favicon.png',
        ])->assertOk()
            ->assertJsonPath('data.favicon_url', 'https://cdn.example.test/favicon.png');

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/settings?locale=ar')
            ->assertOk()
            ->assertJsonPath('data.favicon_url', 'https://cdn.example.test/favicon.png');
    }

    public function test_favicon_url_is_optional_and_rejects_oversized_values(): void
    {
        $this->getJson('/api/settings?locale=ar')
            ->assertOk()
            ->assertJsonPath('data.favicon_url', '');

        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->putJson('/api/settings', [
            'favicon_url' => '',
        ])->assertOk()
            ->assertJsonPath('data.favicon_url', '');

        $this->putJson('/api/settings', [
            'favicon_url' => 'https://cdn.example.test/'.str_repeat('a', 500),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['favicon_url']);
    }

    public function test_guest_cannot_update_favicon_settings(): void
    {
        $this->putJson('/api/settings', [
            'favicon_url' => 'https://cdn.example.test/favicon.png',
        ])->assertUnauthorized();
    }
}
