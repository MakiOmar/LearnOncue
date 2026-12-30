<?php

namespace Tests\Feature;

use App\Models\HomepageSection;
use App\Models\HomepageSectionTranslation;
use App\Support\Homepage\SectionTypeRegistry;
use Database\Seeders\HomepageChromeSeeder;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class HomepageSectionRegistryFieldsTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        $this->seed(HomepageChromeSeeder::class);
    }

    public function test_registry_section_fields_have_database_columns(): void
    {
        $columns = Schema::getColumnListing('homepage_section_translations');

        foreach (SectionTypeRegistry::all() as $type => $def) {
            foreach ($def['section_fields'] as $field) {
                $this->assertContains(
                    $field,
                    $columns,
                    "Section type [{$type}] field [{$field}] has no homepage_section_translations column."
                );
            }
        }
    }

    public function test_each_section_type_saves_and_returns_all_translation_fields(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));

        foreach (HomepageSection::query()->orderBy('sort_order')->get() as $section) {
            $def = SectionTypeRegistry::get($section->type);
            if (! $def) {
                continue;
            }

            $fields = [];
            foreach ($def['section_fields'] as $index => $key) {
                $fields[$key] = "ar-{$section->key}-{$key}-{$index}";
            }

            if ($fields === []) {
                continue;
            }

            $this->putJson("/api/homepage-sections/{$section->id}/locale", [
                'locale' => 'ar',
                'fields' => $fields,
            ])->assertOk();

            $row = HomepageSectionTranslation::query()
                ->where('homepage_section_id', $section->id)
                ->where('locale', 'ar')
                ->firstOrFail();

            foreach ($fields as $key => $expected) {
                $this->assertSame($expected, (string) $row->getAttribute($key), "Section [{$section->key}] field [{$key}] did not persist.");
            }

            $publicFields = collect(
                $this->withHeader('X-Content-Locale', 'ar')
                    ->getJson('/api/public/home')
                    ->json('data.sections'),
            )->firstWhere('key', $section->key)['fields'] ?? [];

            foreach ($fields as $key => $expected) {
                $this->assertSame($expected, $publicFields[$key] ?? null, "Public API missing [{$section->key}.{$key}].");
            }
        }
    }

    public function test_stages_promo_subline_round_trips_on_save(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $stages = HomepageSection::where('key', 'stages')->firstOrFail();
        $value = 'تعليم أفضل .. ومستقبل أقوى';

        $this->putJson("/api/homepage-sections/{$stages->id}/locale", [
            'locale' => 'ar',
            'fields' => array_merge($this->existingArabicFields($stages), ['promo_subline' => $value]),
        ])->assertOk();

        $this->assertSame(
            $value,
            HomepageSectionTranslation::where('homepage_section_id', $stages->id)->where('locale', 'ar')->value('promo_subline'),
        );

        $fields = collect(
            $this->withHeader('X-Content-Locale', 'ar')->getJson('/api/public/home')->json('data.sections'),
        )->firstWhere('key', 'stages')['fields'];

        $this->assertSame($value, $fields['promo_subline']);
    }

    public function test_teachers_section_image_url_persists_in_config(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $teachers = HomepageSection::where('key', 'teachers')->firstOrFail();
        $url = 'https://learnoncueapi.itqandev.com/storage/uploads/portrait.webp';

        $this->putJson("/api/homepage-sections/{$teachers->id}", [
            'config' => array_merge($teachers->config ?? [], ['image_url' => $url]),
        ])->assertOk()->assertJsonPath('data.config.image_url', $url);

        $section = collect(
            $this->withHeader('X-Content-Locale', 'ar')->getJson('/api/public/home')->json('data.sections'),
        )->firstWhere('key', 'teachers');

        $this->assertSame($url, $section['config']['image_url'] ?? null);
    }

    public function test_button_route_rejects_unsafe_targets(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $teachers = HomepageSection::where('key', 'teachers')->firstOrFail();

        $this->putJson("/api/homepage-sections/{$teachers->id}", [
            'config' => ['primary_button_route' => 'javascript:alert(1)'],
        ])->assertUnprocessable();

        $this->putJson("/api/homepage-sections/{$teachers->id}", [
            'config' => array_merge($teachers->config ?? [], ['primary_button_route' => '/courses']),
        ])->assertOk()->assertJsonPath('data.config.primary_button_route', '/courses');
    }

    public function test_injected_design_content_is_reverted(): void
    {
        $migration = require database_path('migrations/2026_12_30_100000_fill_elzaitona_homepage_design_content.php');
        $teachers = HomepageSection::where('key', 'teachers')->firstOrFail();
        $stages = HomepageSection::where('key', 'stages')->firstOrFail();
        $features = HomepageSection::where('key', 'features')->firstOrFail();
        $teacherRow = HomepageSectionTranslation::where('homepage_section_id', $teachers->id)->where('locale', 'ar')->firstOrFail();
        $menuLabels = fn () => array_column($this->withHeader('X-Content-Locale', 'ar')->getJson('/api/public/chrome')->json('data.header.menus.primary'), 'label');

        $migration->up();
        $this->assertSame('', (string) $teacherRow->fresh()->badge);
        $this->assertSame(['الدورات', 'المعلمون', 'اتصل بنا'], $menuLabels());

        $teacherRow->update(['title' => 'تعليم يراعي مستواك، ومعلم يتابع تقدمك', 'primary_button_label' => 'تعرّف على البرامج التعليمية']);
        HomepageSectionTranslation::where('homepage_section_id', $stages->id)->where('locale', 'ar')->update(['primary_button_label' => 'اشترك الآن']);

        $migration->up();
        $this->assertSame('متابعة شخصية', $teacherRow->fresh()->badge);
        $this->assertSame('من بداية التعلم حتى التقدم', $teacherRow->fresh()->subtitle);
        $this->assertSame('/courses', $teachers->fresh()->config['primary_button_route']);
        $this->assertSame($teachers->config['selection'], $teachers->fresh()->config['selection']);
        $this->assertSame('/register', $stages->fresh()->config['primary_button_route']);
        $this->assertSame('/images/elzaitona-corner.webp', $features->fresh()->config['image_url']);
        $this->assertSame(['الرئيسية', 'الكورسات', 'عن المعلم', 'الأسعار', 'من نحن', 'تواصل معنا'], $menuLabels());

        $mobile = Menu::where('key', 'mobile')->firstOrFail();
        $mobile->items()->firstOrFail()->translations()->where('locale', 'ar')->update(['label' => 'رابط معدل']);
        $stages->refresh()->update(['config' => array_merge($stages->config, ['primary_button_route' => '/contact'])]);

        (require database_path('migrations/2026_12_30_110000_revert_elzaitona_homepage_design_content.php'))->up();
        $this->assertArrayNotHasKey('image_url', $features->fresh()->config);
        $this->assertSame('/contact', $stages->fresh()->config['primary_button_route']);
        $this->assertSame(6, $mobile->items()->count());
        $this->assertSame('', (string) $teacherRow->fresh()->badge);
        $this->assertArrayNotHasKey('primary_button_route', $teachers->fresh()->config);
        $this->assertSame(['الدورات', 'المعلمون', 'اتصل بنا'], $menuLabels());
    }

    /**
     * @return array<string, string>
     */
    private function existingArabicFields(HomepageSection $section): array
    {
        $row = HomepageSectionTranslation::where('homepage_section_id', $section->id)->where('locale', 'ar')->firstOrFail();
        $def = SectionTypeRegistry::get($section->type);
        $out = [];
        foreach ($def['section_fields'] as $key) {
            $out[$key] = (string) ($row->getAttribute($key) ?? '');
        }

        return $out;
    }
}