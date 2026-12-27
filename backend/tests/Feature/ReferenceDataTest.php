<?php

namespace Tests\Feature;

use App\Models\EducationalStage;
use App\Models\SchoolType;
use App\Models\Subject;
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

    public function test_reference_data_can_be_created_from_bilingual_names(): void
    {
        $schoolType = $this->postJson('/api/school-types', ['name_ar' => 'حكومي', 'name_en' => 'Public', 'sort_order' => null])
            ->assertCreated()->assertJsonPath('data.name', 'Public')->json('data.id');

        $stage = $this->postJson('/api/educational-stages', [
            'name_ar' => 'ابتدائي', 'name_en' => 'Primary', 'description' => 'First stage', 'description_ar' => 'المرحلة الأولى',
            'order' => 2, 'school_type_ids' => [$schoolType],
        ])->assertCreated()->assertJsonPath('data.sort_order', 2)->json('data.id');
        $this->assertSame('المرحلة الأولى', EducationalStage::find($stage)->description_ar);

        $this->putJson("/api/educational-stages/{$stage}", ['name_ar' => 'ابتدائي', 'name_en' => 'Elementary', 'order' => 3])
            ->assertOk()->assertJsonPath('data.name', 'Elementary')->assertJsonPath('data.sort_order', 3);

        $level = $this->postJson('/api/levels', ['name_ar' => 'الأول', 'educational_stage_id' => $stage, 'level_number' => 1])
            ->assertCreated()->assertJsonPath('data.name', 'الأول')->json('data.id');

        $this->postJson('/api/levels', ['name_ar' => 'مكرر', 'educational_stage_id' => $stage, 'level_number' => 1], ['Accept-Language' => 'ar'])
            ->assertUnprocessable()->assertJsonPath('errors.level_number.0', 'رقم المستوى مستخدم بالفعل في هذه المرحلة التعليمية.');

        $path = $this->postJson('/api/educational-paths', ['name_ar' => 'علمي', 'name_en' => 'Science', 'educational_stage_id' => $stage, 'level_ids' => [$level]])
            ->assertCreated()->assertJsonPath('data.name', 'Science')->json('data.id');

        $subject = $this->postJson('/api/subjects', [
            'name' => '', 'name_ar' => 'رياضيات', 'name_en' => 'Math', 'description' => 'Numbers',
            'educational_stage_ids' => [$stage], 'level_ids' => [$level], 'educational_path_ids' => [$path],
        ])->assertCreated()->assertJsonPath('data.name', 'Math')->json('data.id');
        $this->assertSame('Numbers', Subject::find($subject)->description);

        $this->putJson("/api/subjects/{$subject}", ['name' => null, 'is_active' => false])->assertOk()->assertJsonPath('data.name', 'Math');

        $this->getJson('/api/educational-stages')->assertOk()->assertJsonPath('data.0.subjects_count', 1);
        $this->deleteJson("/api/levels/{$level}")->assertUnprocessable();
        $this->deleteJson("/api/subjects/{$subject}")->assertOk();
        $this->deleteJson("/api/levels/{$level}")->assertOk();
    }

    public function test_school_type_validation_returns_field_errors(): void
    {
        $this->postJson('/api/school-types', [])->assertUnprocessable()->assertJsonValidationErrors('name');

        $type = SchoolType::create(['name' => 'A']);
        $this->putJson("/api/school-types/{$type->id}", ['sort_order' => -1])->assertUnprocessable()->assertJsonValidationErrors('sort_order');
    }

    public function test_validation_messages_follow_accept_language(): void
    {
        $this->postJson('/api/subjects', [], ['Accept-Language' => 'ar'])
            ->assertUnprocessable()->assertJsonPath('errors.name_ar.0', 'حقل الاسم بالعربية مطلوب.');
        $this->assertSame('en', app()->getLocale());

        $this->postJson('/api/subjects', [], ['Accept-Language' => 'en'])
            ->assertUnprocessable()->assertJsonPath('errors.name_ar.0', 'The name ar field is required.');
    }
}
