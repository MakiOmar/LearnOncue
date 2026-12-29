<?php

namespace Tests\Feature;

use App\Models\SiteLanguage;
use App\Models\SiteSettingTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class SiteSettingsPerLocaleSaveTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    public function test_partial_locale_update_preserves_other_locale(): void
    {
        $this->seedWorld();
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        SiteSettingTranslation::updateOrCreate(['locale' => 'ar'], ['site_name' => 'اسم عربي']);
        SiteSettingTranslation::updateOrCreate(['locale' => 'en'], ['site_name' => 'English name']);

        $this->putJson('/api/settings', [
            'translations' => [
                'en' => [
                    'site_name' => 'Updated EN',
                    'site_tagline' => '',
                    'hero_title' => '',
                    'hero_subtitle' => '',
                    'footer_text' => '',
                ],
            ],
        ])->assertOk();

        $this->assertSame('اسم عربي', SiteSettingTranslation::query()->where('locale', 'ar')->value('site_name'));
        $this->assertSame('Updated EN', SiteSettingTranslation::query()->where('locale', 'en')->value('site_name'));
    }

    public function test_clearing_field_with_empty_string_persists(): void
    {
        $this->seedWorld();
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        SiteSettingTranslation::updateOrCreate(
            ['locale' => 'en'],
            ['site_tagline' => 'Old tagline', 'site_name' => 'Name'],
        );

        $this->putJson('/api/settings', [
            'translations' => [
                'en' => [
                    'site_name' => '',
                    'site_tagline' => '',
                    'hero_title' => '',
                    'hero_subtitle' => '',
                    'footer_text' => '',
                ],
            ],
        ])->assertOk();

        $row = SiteSettingTranslation::query()->where('locale', 'en')->first();
        $this->assertNotNull($row);
        $this->assertSame('', $row->site_tagline);
    }

    public function test_inactive_locale_in_payload_is_rejected(): void
    {
        $this->seedWorld();
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $english = SiteLanguage::query()->where('code', 'en')->first();
        $this->assertNotNull($english);
        $english->update(['is_active' => false]);

        $this->putJson('/api/settings', [
            'translations' => [
                'en' => ['site_name' => 'Should fail'],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['translations']);
    }
}