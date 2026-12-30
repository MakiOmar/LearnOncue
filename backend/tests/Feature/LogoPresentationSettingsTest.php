<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class LogoPresentationSettingsTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    public function test_logo_presentation_fields_round_trip_on_public_settings(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->putJson('/api/settings', [
            'logo_display_mode' => 'image',
            'logo_height_desktop' => 44,
            'logo_height_mobile' => 30,
            'logo_show_site_name' => false,
            'logo_url' => 'https://cdn.example.test/elzaitona-lockup.webp',
            'mobile_logo_url' => 'https://cdn.example.test/elzaitona-compact.webp',
        ])->assertOk()
            ->assertJsonPath('data.logo_height_desktop', 44)
            ->assertJsonPath('data.logo_height_mobile', 30)
            ->assertJsonPath('data.logo_show_site_name', false);

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/settings?locale=ar')
            ->assertOk()
            ->assertJsonPath('data.logo_display_mode', 'image')
            ->assertJsonPath('data.logo_height_desktop', 44)
            ->assertJsonPath('data.logo_height_mobile', 30)
            ->assertJsonPath('data.logo_show_site_name', false)
            ->assertJsonPath('data.mobile_logo_url', 'https://cdn.example.test/elzaitona-compact.webp');
    }
}