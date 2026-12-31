<?php

namespace Tests\Feature;

use App\Models\EducationalPath;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class SubjectApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_public_list_keeps_the_envelope_and_omits_admin_translations(): void
    {
        $this->seedWorld();
        $this->taxonomy();

        $response = $this->getJson('/api/subjects')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    [
                        'id',
                        'name',
                        'code',
                        'is_active',
                        'created_at',
                        'updated_at',
                        'educational_stage',
                        'educational_path',
                        'levels',
                        'educational_stages',
                        'school_types',
                        'educational_paths',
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

        $stageId = $this->taxonomy()['stage']->id;
        Sanctum::actingAs($this->makeUser('admin'));
        $byStage = $this->getJson('/api/subjects/by-stage/'.$stageId)->assertOk();
        $byStage->assertJsonPath('success', true);
        $this->assertIsArray($byStage->json('data'));
        $this->assertArrayNotHasKey('data', $byStage->json('data.0'));
    }

    public function test_admin_list_and_show_include_the_translations_map(): void
    {
        $this->seedWorld();
        $subject = $this->taxonomy()['subject'];
        Sanctum::actingAs($this->makeUser('admin'));

        $list = $this->getJson('/api/subjects')->assertOk();
        $this->assertIsArray($list->json('data.0.translations'));
        $this->assertArrayHasKey('ar', $list->json('data.0.translations'));

        $show = $this->getJson('/api/subjects/'.$subject->id)->assertOk();
        $show->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $subject->id);
        $this->assertIsArray($show->json('data.translations'));
        $this->assertArrayNotHasKey('data', $show->json('data'));
    }

    public function test_admin_can_create_update_and_delete_a_subject(): void
    {
        $this->seedWorld();
        $tax = $this->taxonomy();
        $path = EducationalPath::query()->first() ?: $this->withTranslations(EducationalPath::create([
            'name' => 'علمي',
            'educational_stage_id' => $tax['stage']->id,
            'path_type' => 'scientific',
            'is_active' => true,
        ]), ['name' => 'علمي'], ['name' => 'Science']);
        Sanctum::actingAs($this->makeUser('admin'));

        $created = $this->postJson('/api/subjects', [
            'translations' => [
                'ar' => ['name' => 'تجريبي', 'description' => 'وصف'],
                'en' => ['name' => 'Trial', 'description' => 'Notes'],
            ],
            'code' => 'SUB-TRIAL',
            'educational_stage_ids' => [$tax['stage']->id],
            'required_stages' => [$tax['stage']->id],
            'level_ids' => [$tax['level']->id],
            'school_type_ids' => [$tax['schoolType']->id],
            'educational_path_ids' => [$path->id],
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'تجريبي')
            ->assertJsonPath('data.code', 'SUB-TRIAL')
            ->assertJsonPath('data.educational_stages.0.id', $tax['stage']->id)
            ->assertJsonPath('data.levels.0.id', $tax['level']->id)
            ->assertJsonPath('data.school_types.0.id', $tax['schoolType']->id)
            ->assertJsonPath('data.educational_paths.0.id', $path->id);

        $id = $created->json('data.id');
        $this->assertTrue((bool) $created->json('data.educational_stages.0.pivot.is_required'));

        $this->putJson("/api/subjects/{$id}", [
            'translations' => [
                'ar' => ['name' => 'محدث'],
                'en' => ['name' => 'Updated'],
            ],
            'is_active' => false,
            'level_ids' => [],
        ])->assertOk()
            ->assertJsonPath('data.name', 'محدث')
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.levels', [])
            ->assertJsonPath('data.educational_stages.0.id', $tax['stage']->id);

        $this->deleteJson("/api/subjects/{$id}")
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertNull(Subject::find($id));
    }

    public function test_delete_rejects_a_subject_that_still_has_courses(): void
    {
        $this->seedWorld();
        $subject = $this->taxonomy()['subject'];
        $this->makeCourse($this->makeUser('teacher'));
        Sanctum::actingAs($this->makeUser('admin'));

        $this->deleteJson('/api/subjects/'.$subject->id)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertNotNull(Subject::find($subject->id));
    }

    public function test_teacher_cannot_write_subjects(): void
    {
        $this->seedWorld();
        $subject = $this->taxonomy()['subject'];
        Sanctum::actingAs($this->makeUser('teacher'));

        $this->postJson('/api/subjects', [
            'translations' => ['ar' => ['name' => 'س']],
        ])->assertForbidden();
        $this->putJson('/api/subjects/'.$subject->id, [
            'is_active' => false,
        ])->assertForbidden();
        $this->deleteJson('/api/subjects/'.$subject->id)->assertForbidden();
        $this->postJson('/api/subjects/delete-multiple', ['ids' => [$subject->id]])->assertForbidden();
        $this->postJson('/api/subjects/bulk-operations', [
            'action' => 'deactivate',
            'subject_ids' => [$subject->id],
        ])->assertForbidden();
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $this->getJson('/api/subjects?educational_stage_id=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('educational_stage_id');
        $this->getJson('/api/subjects?educational_path_id=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('educational_path_id');
    }

    public function test_by_path_returns_subjects_linked_to_the_path(): void
    {
        $this->seedWorld();
        $tax = $this->taxonomy();
        $path = $this->withTranslations(EducationalPath::create([
            'name' => 'مسار المواد',
            'educational_stage_id' => $tax['stage']->id,
            'path_type' => 'scientific',
            'is_active' => true,
        ]), ['name' => 'مسار المواد'], ['name' => 'Subject path']);
        $tax['subject']->educationalPaths()->syncWithoutDetaching([$path->id]);

        Sanctum::actingAs($this->makeUser('admin'));
        $response = $this->getJson('/api/subjects/by-path/'.$path->id)->assertOk();
        $this->assertTrue(collect($response->json('data'))->contains('id', $tax['subject']->id));
        $this->assertArrayNotHasKey('data', $response->json('data.0'));
    }
}
