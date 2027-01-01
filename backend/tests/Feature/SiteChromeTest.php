<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\MenuItemTranslation;
use Database\Seeders\HomepageChromeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class SiteChromeTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        $this->seed(HomepageChromeSeeder::class);
    }

    public function test_public_chrome_endpoint_returns_menus_for_locale(): void
    {
        $response = $this->withHeader('X-Content-Locale', 'en')
            ->getJson('/api/public/chrome');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.header.menus.primary.0.label', 'Courses');
    }

    public function test_saved_submenu_items_reach_the_public_header(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $menu = Menu::where('key', 'primary')->firstOrFail();
        $row = fn (string $ref, string $label) => [
            'target_type' => 'page',
            'target_ref' => $ref,
            'translations' => ['ar' => ['label' => $label]],
        ];

        $this->putJson("/api/menus/{$menu->id}/items", [
            'items' => [$row('courses', 'الدورات') + ['children' => [$row('about', 'من نحن')]]],
        ])->assertOk()->assertJsonPath('data.items.0.children.0.target_ref', 'about');

        $this->withHeader('X-Content-Locale', 'ar')->getJson('/api/public/chrome')
            ->assertJsonPath('data.header.menus.primary.0.children.0.href', '/about');
    }

    public function test_menu_item_without_translation_is_not_rendered(): void
    {
        $menu = Menu::where('key', 'primary')->firstOrFail();
        $item = MenuItem::create([
            'menu_id' => $menu->id,
            'sort_order' => 99,
            'is_visible' => true,
            'target_type' => 'page',
            'target_ref' => 'home',
        ]);
        MenuItemTranslation::create([
            'menu_item_id' => $item->id,
            'locale' => 'ar',
            'label' => 'الرئيسية',
        ]);

        $english = $this->withHeader('X-Content-Locale', 'en')
            ->getJson('/api/public/chrome')
            ->json('data.header.menus.primary');

        $ids = collect($english)->pluck('id');
        $this->assertFalse($ids->contains($item->id));
    }

    public function test_invalid_custom_url_is_refused(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $menu = Menu::where('key', 'footer_social')->firstOrFail();

        $response = $this->putJson("/api/menus/{$menu->id}/items", [
            'items' => [
                [
                    'sort_order' => 1,
                    'is_visible' => true,
                    'target_type' => 'custom',
                    'custom_url' => 'javascript:alert(1)',
                    'config' => ['provider' => 'facebook'],
                    'translations' => [
                        'ar' => ['label' => 'فيسبوك'],
                        'en' => ['label' => 'Facebook'],
                    ],
                ],
            ],
        ]);

        $response->assertStatus(422);
    }

    public function test_admin_menu_detail_flags_missing_course_target(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $menu = Menu::where('key', 'primary')->firstOrFail();
        $ghostCourseId = (int) Course::query()->max('id') + 9999;

        MenuItem::create([
            'menu_id' => $menu->id,
            'sort_order' => 88,
            'is_visible' => true,
            'target_type' => 'course',
            'target_ref' => (string) $ghostCourseId,
        ]);
        MenuItemTranslation::create([
            'menu_item_id' => MenuItem::query()->where('menu_id', $menu->id)->where('target_ref', (string) $ghostCourseId)->firstOrFail()->id,
            'locale' => 'ar',
            'label' => 'دورة وهمية',
        ]);

        $detail = $this->getJson("/api/menus/{$menu->id}")
            ->assertOk()
            ->json('data.items');

        $flagged = collect($detail)->firstWhere('target_ref', (string) $ghostCourseId);
        $this->assertIsArray($flagged);
        $this->assertTrue($flagged['target_missing']);
    }

    public function test_chrome_menu_query_count_does_not_grow_with_item_count(): void
    {
        $menu = Menu::where('key', 'primary')->firstOrFail();
        $teacher = $this->makeUser('teacher');
        $this->addCourseMenuItem($menu, $this->makeCourse($teacher, ['slug' => 'menu-course-1']), 40);

        $one = $this->chromeQueryCount();

        for ($i = 2; $i <= 6; $i++) {
            $this->addCourseMenuItem($menu, $this->makeCourse($teacher, ['slug' => 'menu-course-'.$i]), 40 + $i);
        }

        $this->assertSame($one, $this->chromeQueryCount());
    }

    public function test_menu_hides_courses_that_are_not_publicly_listed(): void
    {
        $menu = Menu::where('key', 'primary')->firstOrFail();
        $teacher = $this->makeUser('teacher');
        $this->addCourseMenuItem($menu, $this->makeCourse($teacher, ['slug' => 'menu-visible']), 40);
        $this->addCourseMenuItem($menu, $this->makeCourse($teacher, ['slug' => 'menu-scheduled', 'published_at' => now()->addDay()]), 41);

        $chrome = $this->withHeader('X-Content-Locale', 'en')->getJson('/api/public/chrome?locale=en')->assertOk()->getContent();
        $this->assertStringContainsString('menu-visible', $chrome);
        $this->assertStringNotContainsString('menu-scheduled', $chrome);

        $teacher->update(['approval_status' => 'rejected']);
        $chrome = $this->withHeader('X-Content-Locale', 'en')->getJson('/api/public/chrome?locale=en')->assertOk()->getContent();
        $this->assertStringNotContainsString('menu-visible', $chrome);
    }

    private function addCourseMenuItem(Menu $menu, Course $course, int $sortOrder): void
    {
        $item = MenuItem::create([
            'menu_id' => $menu->id,
            'sort_order' => $sortOrder,
            'is_visible' => true,
            'target_type' => 'course',
            'target_ref' => (string) $course->id,
        ]);
        MenuItemTranslation::create([
            'menu_item_id' => $item->id,
            'locale' => 'ar',
            'label' => $course->title,
        ]);
        MenuItemTranslation::create([
            'menu_item_id' => $item->id,
            'locale' => 'en',
            'label' => $course->title,
        ]);
    }

    private function chromeQueryCount(): int
    {
        $this->withHeader('X-Content-Locale', 'en')->getJson('/api/public/chrome?locale=en')->assertOk();
        $this->app->forgetScopedInstances();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->withHeader('X-Content-Locale', 'en')->getJson('/api/public/chrome?locale=en')->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
