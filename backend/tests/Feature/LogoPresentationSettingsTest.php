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
            'dark_logo_url' => 'https://cdn.example.test/elzaitona-lockup-dark.webp',
            'dark_mobile_logo_url' => 'https://cdn.example.test/elzaitona-compact-dark.webp',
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
            ->assertJsonPath('data.mobile_logo_url', 'https://cdn.example.test/elzaitona-compact.webp')
            ->assertJsonPath('data.dark_logo_url', 'https://cdn.example.test/elzaitona-lockup-dark.webp')
            ->assertJsonPath('data.dark_mobile_logo_url', 'https://cdn.example.test/elzaitona-compact-dark.webp');
    }

    public function test_dark_logo_urls_are_optional_and_reject_oversized_values(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->putJson('/api/settings', [
            'dark_logo_url' => '',
            'dark_mobile_logo_url' => '',
        ])->assertOk()
            ->assertJsonPath('data.dark_logo_url', '')
            ->assertJsonPath('data.dark_mobile_logo_url', '');

        $this->putJson('/api/settings', [
            'dark_logo_url' => 'https://cdn.example.test/'.str_repeat('a', 500),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['dark_logo_url']);
    }

    public function test_guest_cannot_update_dark_logo_settings(): void
    {
        $this->putJson('/api/settings', [
            'dark_logo_url' => 'https://cdn.example.test/dark.webp',
        ])->assertUnauthorized();
    }

    public function test_text_logo_mode_and_site_name_round_trip(): void
    {
        $this->seedWorld();
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->putJson('/api/settings', [
            'logo_display_mode' => 'text',
            'logo_show_site_name' => true,
            'translations' => [
                'ar' => ['site_name' => 'منصة الاختبار'],
            ],
        ])->assertOk()
            ->assertJsonPath('data.logo_display_mode', 'text')
            ->assertJsonPath('data.logo_show_site_name', true);

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/settings?locale=ar')
            ->assertOk()
            ->assertJsonPath('data.logo_display_mode', 'text')
            ->assertJsonPath('data.site_name', 'منصة الاختبار');
    }

    public function test_image_mode_can_show_the_site_name_beside_the_logo(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->putJson('/api/settings', [
            'logo_display_mode' => 'image',
            'logo_show_site_name' => true,
            'logo_url' => 'https://cdn.example.test/logo.webp',
        ])->assertOk()
            ->assertJsonPath('data.logo_display_mode', 'image')
            ->assertJsonPath('data.logo_show_site_name', true);
    }

    public function test_invalid_logo_display_mode_is_rejected(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->putJson('/api/settings', [
            'logo_display_mode' => 'both',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['logo_display_mode']);
    }
}
