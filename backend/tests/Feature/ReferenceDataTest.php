<?php

namespace Tests\Feature;

use App\Models\EducationalStage;
use App\Models\EducationalStageTranslation;
use App\Models\SchoolType;
use App\Models\Subject;
use App\Models\SubjectTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class ReferenceDataTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs($this->makeUser('admin'));
    }

    public function test_reference_data_can_be_created_from_translations(): void
    {
        $schoolType = $this->postJson('/api/school-types', [
            'translations' => ['ar' => ['name' => 'حكومي'], 'en' => ['name' => 'Public']],
            'sort_order' => null,
        ])->assertCreated()->assertJsonPath('data.name', 'حكومي')->json('data.id');

        $stage = $this->postJson('/api/educational-stages', [
            'translations' => [
                'ar' => ['name' => 'ابتدائي', 'description' => 'المرحلة الأولى'],
                'en' => ['name' => 'Primary', 'description' => 'First stage'],
            ],
            'order' => 2, 'school_type_ids' => [$schoolType],
        ])->assertCreated()->assertJsonPath('data.sort_order', 2)->json('data.id');
        $this->assertSame('المرحلة الأولى', EducationalStageTranslation::where('educational_stage_id', $stage)->where('locale', 'ar')->value('description'));

        $this->putJson("/api/educational-stages/{$stage}", [
            'translations' => ['ar' => ['name' => 'ابتدائي'], 'en' => ['name' => 'Elementary']],
            'order' => 3,
        ])->assertOk()->assertJsonPath('data.name', 'ابتدائي')->assertJsonPath('data.sort_order', 3);

        $level = $this->postJson('/api/levels', [
            'translations' => ['ar' => ['name' => 'الأول']],
            'educational_stage_id' => $stage,
            'level_number' => 1,
        ])->assertCreated()->assertJsonPath('data.name', 'الأول')->json('data.id');

        $this->postJson('/api/levels', [
            'translations' => ['ar' => ['name' => 'مكرر']],
            'educational_stage_id' => $stage,
            'level_number' => 1,
        ], ['Accept-Language' => 'ar'])
            ->assertUnprocessable()->assertJsonPath('errors.level_number.0', 'رقم المستوى مستخدم بالفعل في هذه المرحلة التعليمية.');

        $path = $this->postJson('/api/educational-paths', [
            'translations' => ['ar' => ['name' => 'علمي'], 'en' => ['name' => 'Science']],
            'educational_stage_id' => $stage,
            'level_ids' => [$level],
        ])->assertCreated()->assertJsonPath('data.name', 'علمي')->json('data.id');

        $subject = $this->postJson('/api/subjects', [
            'translations' => [
                'ar' => ['name' => 'رياضيات', 'description' => 'أرقام'],
                'en' => ['name' => 'Math', 'description' => 'Numbers'],
            ],
            'educational_stage_ids' => [$stage], 'level_ids' => [$level], 'educational_path_ids' => [$path],
        ])->assertCreated()->assertJsonPath('data.name', 'رياضيات')->json('data.id');
        $this->assertSame('أرقام', SubjectTranslation::where('subject_id', $subject)->where('locale', 'ar')->value('description'));

        $this->putJson("/api/subjects/{$subject}", ['is_active' => false])->assertOk()->assertJsonPath('data.name', 'رياضيات');

        $this->getJson('/api/educational-stages')->assertOk()->assertJsonPath('data.0.subjects_count', 1);
        $this->deleteJson("/api/levels/{$level}")->assertUnprocessable();
        $this->deleteJson("/api/subjects/{$subject}")->assertOk();
        $this->deleteJson("/api/levels/{$level}")->assertOk();
    }

    public function test_subject_bulk_operations_validate_and_guard_in_use_subjects(): void
    {
        $this->seedWorld();
        $free = $this->postJson('/api/subjects', [
            'translations' => ['ar' => ['name' => 'أحياء'], 'en' => ['name' => 'Biology']],
        ])->assertCreated()->json('data.id');
        $used = $this->taxonomy()['subject']->id;
        $this->makeCourse($this->makeUser('teacher'));

        $this->postJson('/api/subjects/bulk-operations', ['action' => 'activate', 'subject_ids' => []])
            ->assertStatus(422)->assertJsonValidationErrors('subject_ids');
        $this->postJson('/api/subjects/bulk-operations', ['action' => 'delete', 'subject_ids' => range(1, 501)])
            ->assertStatus(422)->assertJsonValidationErrors('subject_ids');
        $this->postJson('/api/subjects/delete-multiple', ['ids' => []])
            ->assertStatus(422)->assertJsonValidationErrors('ids');

        $this->postJson('/api/subjects/bulk-operations', ['action' => 'deactivate', 'subject_ids' => [$free]])
            ->assertOk()->assertJsonPath('data.affected_count', 1);
        $this->assertFalse((bool) Subject::find($free)->is_active);

        $this->postJson('/api/subjects/bulk-operations', ['action' => 'delete', 'subject_ids' => [$used]])
            ->assertStatus(422);
        $this->assertNotNull(Subject::find($used));

        $this->postJson('/api/subjects/delete-multiple', ['ids' => [$free]])
            ->assertOk()->assertJsonPath('data.deleted_count', 1);
        $this->assertNull(Subject::find($free));

        Sanctum::actingAs($this->makeUser('teacher'));
        $this->postJson('/api/subjects/bulk-operations', ['action' => 'activate', 'subject_ids' => [$used]])->assertForbidden();
    }

    public function test_level_delete_multiple_validates_and_guards_in_use_levels(): void
    {
        $this->seedWorld();
        $stage = $this->taxonomy()['stage']->id;
        $free = $this->postJson('/api/levels', [
            'translations' => ['ar' => ['name' => 'مستوى حر']],
            'educational_stage_id' => $stage,
            'level_number' => 9,
        ])->assertCreated()->json('data.id');
        $used = $this->taxonomy()['level']->id;
        $this->makeCourse($this->makeUser('teacher'));

        $this->postJson('/api/levels/delete-multiple', ['ids' => []])
            ->assertStatus(422)->assertJsonValidationErrors('ids');
        $this->postJson('/api/levels/delete-multiple', ['ids' => range(1, 501)])
            ->assertStatus(422)->assertJsonValidationErrors('ids');
        $this->postJson('/api/levels/delete-multiple', ['ids' => [$used]])
            ->assertStatus(422);
        $this->postJson('/api/levels/delete-multiple', ['ids' => [$free]])
            ->assertOk()->assertJsonPath('data.deleted_count', 1);

        Sanctum::actingAs($this->makeUser('teacher'));
        $this->postJson('/api/levels/delete-multiple', ['ids' => [$used]])->assertForbidden();
    }

    public function test_school_type_validation_returns_field_errors(): void
    {
        $this->postJson('/api/school-types', [])->assertUnprocessable()->assertJsonValidationErrors('translations');

        $type = SchoolType::create(['name' => 'A']);
        $this->putJson("/api/school-types/{$type->id}", ['sort_order' => -1])->assertUnprocessable()->assertJsonValidationErrors('sort_order');
    }

    public function test_validation_messages_follow_accept_language(): void
    {
        $this->postJson('/api/subjects', [], ['Accept-Language' => 'ar'])
            ->assertUnprocessable()->assertJsonPath('errors.translations.0', 'حقل translations مطلوب.');
        $this->assertSame('en', app()->getLocale());

        $this->postJson('/api/subjects', [], ['Accept-Language' => 'en'])
            ->assertUnprocessable()->assertJsonPath('errors.translations.0', 'The translations field is required.');
    }

    public function test_legacy_taxonomy_fields_are_rejected(): void
    {
        $this->postJson('/api/subjects', [
            'name_ar' => 'رياضيات',
            'translations' => ['ar' => ['name' => 'رياضيات']],
        ])->assertUnprocessable()->assertJsonValidationErrors('name_ar');
    }
}
