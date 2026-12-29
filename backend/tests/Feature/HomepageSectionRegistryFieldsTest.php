<?php

namespace Tests\Feature;

use App\Models\HomepageSection;
use App\Models\HomepageSectionTranslation;
use App\Support\Homepage\SectionTypeRegistry;
use Database\Seeders\HomepageChromeSeeder;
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