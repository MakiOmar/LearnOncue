<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\EducationalPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class EducationalPathApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_public_list_keeps_the_envelope_and_omits_admin_translations(): void
    {
        $this->seedWorld();
        $this->makePath();

        $response = $this->getJson('/api/educational-paths')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    [
                        'id',
                        'name',
                        'educational_stage_id',
                        'path_type',
                        'is_active',
                        'created_at',
                        'updated_at',
                        'educational_stage',
                        'levels',
                        'school_types',
                        'translation' => [
                            'requested_locale',
                            'resolved_locale',
                            'is_fallback',
                            'is_missing',
                            'available_locales',
                            'name',
                        ],
                    ],
                ],
            ]);

        $this->assertArrayNotHasKey('translations', $response->json('data.0'));
        $this->assertArrayNotHasKey('data', $response->json('data.0'));

        $tax = $this->taxonomy();
        Sanctum::actingAs($this->makeUser('admin'));
        $byStage = $this->getJson('/api/educational-paths/by-stage/'.$tax['stage']->id)->assertOk();
        $byStage->assertJsonPath('success', true);
        $this->assertIsArray($byStage->json('data'));
        $this->assertArrayNotHasKey('data', $byStage->json('data.0'));

        $byLevel = $this->getJson('/api/educational-paths/by-level/'.$tax['level']->id)->assertOk();
        $byLevel->assertJsonPath('success', true);
        $this->assertIsArray($byLevel->json('data'));
    }

    public function test_admin_list_and_show_include_the_translations_map(): void
    {
        $this->seedWorld();
        $path = $this->makePath();
        Sanctum::actingAs($this->makeUser('admin'));

        $list = $this->getJson('/api/educational-paths')->assertOk();
        $this->assertIsArray($list->json('data.0.translations'));
        $this->assertArrayHasKey('ar', $list->json('data.0.translations'));

        $show = $this->getJson('/api/educational-paths/'.$path->id)->assertOk();
        $show->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $path->id);
        $this->assertIsArray($show->json('data.translations'));
        $this->assertArrayNotHasKey('data', $show->json('data'));
        $this->assertArrayNotHasKey('levels', $show->json('data'));
    }

    public function test_admin_can_create_update_and_delete_an_educational_path(): void
    {
        $this->seedWorld();
        $tax = $this->taxonomy();
        Sanctum::actingAs($this->makeUser('admin'));

        $created = $this->postJson('/api/educational-paths', [
            'translations' => [
                'ar' => ['name' => 'تجريبي'],
                'en' => ['name' => 'Trial'],
            ],
            'educational_stage_id' => $tax['stage']->id,
            'path_type' => 'scientific',
            'school_type_ids' => [$tax['schoolType']->id],
            'required_school_types' => [$tax['schoolType']->id],
            'level_ids' => [$tax['level']->id],
            'required_levels' => [$tax['level']->id],
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'تجريبي')
            ->assertJsonPath('data.path_type', 'scientific')
            ->assertJsonPath('data.educational_stage.id', $tax['stage']->id)
            ->assertJsonPath('data.school_types.0.id', $tax['schoolType']->id)
            ->assertJsonPath('data.levels.0.id', $tax['level']->id);

        $id = $created->json('data.id');
        $this->assertTrue((bool) $created->json('data.school_types.0.pivot.is_required'));
        $this->assertTrue((bool) $created->json('data.levels.0.pivot.is_required'));

        $this->putJson("/api/educational-paths/{$id}", [
            'translations' => [
                'ar' => ['name' => 'محدث'],
                'en' => ['name' => 'Updated'],
            ],
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'محدث')
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.levels.0.id', $tax['level']->id);

        $this->putJson("/api/educational-paths/{$id}", [
            'level_ids' => [],
            'school_type_ids' => [],
        ])->assertOk()
            ->assertJsonPath('data.levels', [])
            ->assertJsonPath('data.school_types', []);

        $this->deleteJson("/api/educational-paths/{$id}")
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertNull(EducationalPath::find($id));
    }

    public function test_delete_rejects_a_path_that_still_has_content(): void
    {
        $this->seedWorld();
        $path = $this->makePath();
        $tax = $this->taxonomy();
        Content::create([
            'subject_id' => $tax['subject']->id,
            'educational_stage_id' => $tax['stage']->id,
            'path_id' => $path->id,
            'teacher_id' => $this->makeUser('teacher')->id,
            'teaching_language' => 'Arabic',
            'status' => 'published',
        ]);
        Sanctum::actingAs($this->makeUser('admin'));

        $this->deleteJson('/api/educational-paths/'.$path->id)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertNotNull(EducationalPath::find($path->id));
    }

    public function test_teacher_cannot_write_educational_paths(): void
    {
        $this->seedWorld();
        $path = $this->makePath();
        Sanctum::actingAs($this->makeUser('teacher'));

        $this->postJson('/api/educational-paths', [
            'translations' => ['ar' => ['name' => 'س']],
            'educational_stage_id' => $path->educational_stage_id,
        ])->assertForbidden();
        $this->putJson('/api/educational-paths/'.$path->id, [
            'is_active' => false,
        ])->assertForbidden();
        $this->deleteJson('/api/educational-paths/'.$path->id)->assertForbidden();
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $this->getJson('/api/educational-paths?educational_stage_id=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('educational_stage_id');
    }

    public function test_create_rejects_legacy_name_fields(): void
    {
        $this->seedWorld();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/educational-paths', [
            'name_ar' => 'علمي',
            'translations' => ['ar' => ['name' => 'علمي']],
            'educational_stage_id' => $this->taxonomy()['stage']->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('name_ar');
    }

    private function makePath(): EducationalPath
    {
        $tax = $this->taxonomy();
        $path = $this->withTranslations(EducationalPath::create([
            'name' => 'مسار الاختبار',
            'educational_stage_id' => $tax['stage']->id,
            'path_type' => 'scientific',
            'is_active' => true,
        ]), ['name' => 'مسار الاختبار'], ['name' => 'Test path']);
        $path->levels()->syncWithoutDetaching([$tax['level']->id]);
        $path->schoolTypes()->syncWithoutDetaching([$tax['schoolType']->id]);

        return $path;
    }
}
