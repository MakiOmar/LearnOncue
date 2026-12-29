<?php

namespace Tests\Feature;

use App\Models\HomepageSection;
use App\Models\HomepageSectionTranslation;
use App\Models\Menu;
use App\Services\HomepageSectionService;
use Database\Seeders\HomepageChromeSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class HomepageChromeSchemaTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_homepage_section_translation_rejects_unknown_locale(): void
    {
        $section = HomepageSection::create([
            'key' => 'test-section',
            'type' => 'stages',
            'sort_order' => 99,
            'is_visible' => true,
        ]);

        $this->expectException(QueryException::class);
        HomepageSectionTranslation::create([
            'homepage_section_id' => $section->id,
            'locale' => 'zz',
            'title' => 'Bad',
        ]);
    }

    public function test_second_hero_section_is_refused(): void
    {
        HomepageSection::create([
            'key' => 'hero-a',
            'type' => 'hero',
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        $service = app(HomepageSectionService::class);

        $this->expectException(ValidationException::class);
        $service->create([
            'key' => 'hero-b',
            'type' => 'hero',
            'sort_order' => 2,
            'is_visible' => true,
        ]);
    }

    public function test_homepage_chrome_seeder_is_idempotent(): void
    {
        $this->seed(HomepageChromeSeeder::class);
        $countsFirst = [
            'sections' => HomepageSection::count(),
            'menus' => Menu::count(),
        ];

        $this->seed(HomepageChromeSeeder::class);

        $this->assertSame($countsFirst['sections'], HomepageSection::count());
        $this->assertSame($countsFirst['menus'], Menu::count());
        $this->assertSame(5, HomepageSection::count());
        $this->assertSame(4, Menu::count());
    }

    public function test_seeded_chrome_matches_live_navigation_labels_in_both_languages(): void
    {
        $this->seed(HomepageChromeSeeder::class);

        $primary = Menu::where('key', 'primary')->firstOrFail();
        $courses = $primary->items()->where('target_ref', 'courses')->whereNull('parent_id')->firstOrFail();

        $this->assertSame('الدورات', $courses->translations()->where('locale', 'ar')->value('label'));
        $this->assertSame('Courses', $courses->translations()->where('locale', 'en')->value('label'));

        $hero = HomepageSection::where('type', 'hero')->firstOrFail();
        $this->assertSame(
            'Browse Courses',
            $hero->translations()->where('locale', 'en')->value('primary_button_label'),
        );
    }
}