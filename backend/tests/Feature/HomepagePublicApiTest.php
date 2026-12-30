<?php

namespace Tests\Feature;

use App\Models\EducationalStage;
use App\Models\EducationalStageTranslation;
use App\Models\HomepageSection;
use App\Models\HomepageSectionTranslation;
use Database\Seeders\HomepageChromeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class HomepagePublicApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        $this->seed(HomepageChromeSeeder::class);
    }

    public function test_home_includes_legacy_stats_sections_and_chrome(): void
    {
        $data = $this->withHeader('X-Content-Locale', 'en')
            ->getJson('/api/public/home')
            ->assertOk()
            ->json('data');

        foreach (['teachers', 'courses', 'lessons', 'students'] as $key) {
            $this->assertArrayHasKey($key, $data);
            $this->assertIsInt($data[$key]);
        }

        $this->assertArrayHasKey('sections', $data);
        $this->assertArrayHasKey('chrome', $data);
        $this->assertArrayHasKey('header', $data['chrome']);
        $this->assertCount(5, $data['sections']);
        $keys = array_column($data['sections'], 'key');
        $this->assertSame(['hero', 'stages', 'subjects', 'teachers', 'features'], $keys);
    }

    public function test_hidden_section_is_absent_from_payload(): void
    {
        HomepageSection::where('key', 'features')->update(['is_visible' => false]);

        $sections = $this->withHeader('X-Content-Locale', 'en')
            ->getJson('/api/public/home')
            ->json('data.sections');

        $this->assertNull(collect($sections)->firstWhere('key', 'features'));
    }

    public function test_section_without_locale_translation_is_absent(): void
    {
        $hero = HomepageSection::where('key', 'hero')->firstOrFail();
        HomepageSectionTranslation::where('homepage_section_id', $hero->id)->where('locale', 'en')->delete();

        $sections = $this->withHeader('X-Content-Locale', 'en')
            ->getJson('/api/public/home')
            ->json('data.sections');

        $this->assertNull(collect($sections)->firstWhere('key', 'hero'));

        $arabic = $this->withHeader('X-Content-Locale', 'ar')
            ->getJson('/api/public/home')
            ->json('data.sections');

        $this->assertNotNull(collect($arabic)->firstWhere('key', 'hero'));
    }

    public function test_empty_authored_field_does_not_hide_section(): void
    {
        $hero = HomepageSection::where('key', 'hero')->firstOrFail();
        HomepageSectionTranslation::where('homepage_section_id', $hero->id)->where('locale', 'en')->update([
            'subtitle' => '',
        ]);

        $section = collect($this->withHeader('X-Content-Locale', 'en')
            ->getJson('/api/public/home')
            ->json('data.sections'))
            ->firstWhere('key', 'hero');

        $this->assertNotNull($section);
        $this->assertSame('', $section['fields']['subtitle']);
    }

    public function test_manual_stage_selection_skips_deleted_stage(): void
    {
        $stages = HomepageSection::where('key', 'stages')->firstOrFail();
        $ids = $stages->config['selection']['record_ids'] ?? [];
        $this->assertNotEmpty($ids);
        $removeId = (int) $ids[0];
        EducationalStage::whereKey($removeId)->delete();

        $section = collect($this->withHeader('X-Content-Locale', 'en')
            ->getJson('/api/public/home')
            ->json('data.sections'))
            ->firstWhere('key', 'stages');

        $this->assertNotNull($section);
        $returnedIds = collect($section['selection']['records'])->pluck('id')->all();
        $this->assertNotContains($removeId, $returnedIds);
    }

    public function test_stage_records_include_translated_description(): void
    {
        $stagesSection = HomepageSection::where('key', 'stages')->firstOrFail();
        $stageId = (int) ($stagesSection->config['selection']['record_ids'][0] ?? 0);
        $this->assertGreaterThan(0, $stageId);

        EducationalStageTranslation::query()->updateOrCreate(
            ['educational_stage_id' => $stageId, 'locale' => 'ar'],
            ['name' => 'مرحلة تجريبية', 'description' => 'ابدأ رحلتك التعليمية'],
        );

        $records = collect(
            collect($this->withHeader('X-Content-Locale', 'ar')
                ->getJson('/api/public/home')
                ->json('data.sections'))
                ->firstWhere('key', 'stages')['selection']['records'] ?? [],
        );

        $record = $records->firstWhere('id', $stageId);
        $this->assertNotNull($record);
        $this->assertSame('ابدأ رحلتك التعليمية', $record['description']);
    }

    public function test_unknown_section_type_is_skipped_and_logged(): void
    {
        Log::shouldReceive('warning')
            ->once()
            ->with('homepage.section.unknown_type', \Mockery::on(fn ($ctx) => $ctx['type'] === 'orphan_type'));

        HomepageSection::create([
            'key' => 'orphan',
            'type' => 'orphan_type',
            'sort_order' => 99,
            'is_visible' => true,
            'config' => [],
        ]);

        $this->withHeader('X-Content-Locale', 'en')
            ->getJson('/api/public/home')
            ->assertOk();
    }

    public function test_reorder_changes_public_section_order_after_cache_bump(): void
    {
        $features = HomepageSection::where('key', 'features')->firstOrFail();
        $hero = HomepageSection::where('key', 'hero')->firstOrFail();

        Sanctum::actingAs($this->makeUser('admin'));

        $order = HomepageSection::query()->orderBy('sort_order')->pluck('id');
        $payload = ['order' => []];
        $sort = 10;
        foreach ($order as $id) {
            if ((int) $id === $features->id) {
                $payload['order'][] = ['id' => $features->id, 'sort_order' => 1];
            } elseif ((int) $id === $hero->id) {
                $payload['order'][] = ['id' => $hero->id, 'sort_order' => 2];
            } else {
                $payload['order'][] = ['id' => (int) $id, 'sort_order' => $sort];
                $sort += 10;
            }
        }

        $this->putJson('/api/homepage-sections-reorder', $payload)->assertOk();

        $keys = array_column(
            $this->withHeader('X-Content-Locale', 'en')->getJson('/api/public/home')->json('data.sections'),
            'key',
        );

        $this->assertSame('features', $keys[0]);
    }

    public function test_save_locale_does_not_mutate_other_locale_rows(): void
    {
        $hero = HomepageSection::where('key', 'hero')->firstOrFail();
        $englishBefore = HomepageSectionTranslation::where('homepage_section_id', $hero->id)->where('locale', 'en')->firstOrFail()->title;

        Sanctum::actingAs($this->makeUser('admin'));

        $this->putJson("/api/homepage-sections/{$hero->id}/locale", [
            'locale' => 'ar',
            'fields' => [
                'title' => 'عنوان محدث',
                'subtitle' => 'وصف',
                'primary_button_label' => 'زر',
                'secondary_button_label' => 'زر 2',
            ],
        ])->assertOk();

        $englishAfter = HomepageSectionTranslation::where('homepage_section_id', $hero->id)->where('locale', 'en')->firstOrFail()->title;
        $this->assertSame($englishBefore, $englishAfter);
    }

    public function test_second_hero_singleton_is_refused(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/homepage-sections', ['type' => 'hero'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['type']);
    }

    public function test_admin_can_set_hero_video_url_and_feature_item_icons(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $hero = HomepageSection::where('key', 'hero')->firstOrFail();
        $features = HomepageSection::where('key', 'features')->firstOrFail();

        $this->putJson("/api/homepage-sections/{$hero->id}", [
            'config' => array_merge($hero->config ?? [], ['video_url' => 'https://www.youtube.com/watch?v=test123']),
        ])->assertOk()->assertJsonPath('data.config.video_url', 'https://www.youtube.com/watch?v=test123');

        $itemId = $features->items()->orderBy('sort_order')->value('id');
        $this->assertNotNull($itemId);

        $this->putJson("/api/homepage-sections/{$features->id}/locale", [
            'locale' => 'ar',
            'fields' => ['title' => 'لماذا؟'],
            'items' => [
                [
                    'id' => $itemId,
                    'sort_order' => 10,
                    'is_visible' => true,
                    'icon' => 'chart',
                    'fields' => ['title' => 'عنوان', 'description' => 'وصف'],
                ],
            ],
        ])->assertOk();

        $this->assertSame('chart', $features->items()->whereKey($itemId)->value('icon'));
    }
}