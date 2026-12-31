<?php

namespace Tests\Feature;

use App\Models\EducationalStage;
use App\Models\SchoolType;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class EducationalStageApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_public_list_keeps_the_envelope_and_omits_admin_translations(): void
    {
        $this->seedWorld();
        $this->taxonomy();

        $response = $this->getJson('/api/educational-stages')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    [
                        'id',
                        'name',
                        'sort_order',
                        'is_active',
                        'image_url',
                        'created_at',
                        'updated_at',
                        'school_types',
                        'subjects_count',
                        'students_count',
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
        $bySchoolType = $this->getJson('/api/educational-stages/by-school-type/'.$tax['schoolType']->id)->assertOk();
        $bySchoolType->assertJsonPath('success', true);
        $this->assertIsArray($bySchoolType->json('data'));
        $this->assertArrayNotHasKey('data', $bySchoolType->json('data.0'));
    }

    public function test_admin_list_and_show_include_the_translations_map(): void
    {
        $this->seedWorld();
        $stage = $this->taxonomy()['stage'];
        Sanctum::actingAs($this->makeUser('admin'));

        $list = $this->getJson('/api/educational-stages')->assertOk();
        $this->assertIsArray($list->json('data.0.translations'));
        $this->assertArrayHasKey('ar', $list->json('data.0.translations'));

        $show = $this->getJson('/api/educational-stages/'.$stage->id)->assertOk();
        $show->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $stage->id);
        $this->assertIsArray($show->json('data.translations'));
        $this->assertArrayNotHasKey('data', $show->json('data'));
    }

    public function test_admin_can_create_update_and_delete_an_educational_stage(): void
    {
        $this->seedWorld();
        $tax = $this->taxonomy();
        Sanctum::actingAs($this->makeUser('admin'));

        $created = $this->postJson('/api/educational-stages', [
            'translations' => [
                'ar' => ['name' => 'تجريبي', 'description' => 'وصف'],
                'en' => ['name' => 'Trial', 'description' => 'Notes'],
            ],
            'order' => 9,
            'school_type_ids' => [$tax['schoolType']->id],
            'required_school_types' => [$tax['schoolType']->id],
            'image_url' => 'https://cdn.example.test/stage.jpg',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'تجريبي')
            ->assertJsonPath('data.sort_order', 9)
            ->assertJsonPath('data.image_url', 'https://cdn.example.test/stage.jpg')
            ->assertJsonPath('data.school_types.0.id', $tax['schoolType']->id);

        $id = $created->json('data.id');
        $this->assertTrue((bool) $created->json('data.school_types.0.pivot.is_required'));

        $this->putJson("/api/educational-stages/{$id}", [
            'translations' => [
                'ar' => ['name' => 'محدث'],
                'en' => ['name' => 'Updated'],
            ],
            'order' => 10,
            'is_active' => false,
            'image_url' => '',
        ])->assertOk()
            ->assertJsonPath('data.name', 'محدث')
            ->assertJsonPath('data.sort_order', 10)
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.image_url', null)
            ->assertJsonPath('data.school_types.0.id', $tax['schoolType']->id);

        $this->putJson("/api/educational-stages/{$id}", [
            'school_type_ids' => [],
        ])->assertOk()
            ->assertJsonPath('data.school_types', []);

        $this->deleteJson("/api/educational-stages/{$id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.deleted_stage', 'محدث');
        $this->assertNull(EducationalStage::find($id));
    }

    public function test_create_without_school_types_attaches_every_school_type(): void
    {
        $this->seedWorld();
        $this->taxonomy();
        Sanctum::actingAs($this->makeUser('admin'));

        $created = $this->postJson('/api/educational-stages', [
            'translations' => ['ar' => ['name' => 'مرحلة عامة']],
            'order' => 4,
        ])->assertCreated();

        $attached = collect($created->json('data.school_types'))->pluck('id')->sort()->values()->all();
        $expected = SchoolType::query()->pluck('id')->sort()->values()->all();
        $this->assertSame($expected, $attached);
    }

    public function test_delete_removes_related_subjects(): void
    {
        $this->seedWorld();
        Sanctum::actingAs($this->makeUser('admin'));

        $stage = $this->withTranslations(EducationalStage::create([
            'name' => 'مرحلة للحذف',
            'sort_order' => 20,
            'is_active' => true,
        ]), ['name' => 'مرحلة للحذف'], ['name' => 'Stage to delete']);
        $subject = $this->withTranslations(Subject::create([
            'name' => 'مادة المرحلة',
            'code' => 'STG-DEL',
            'sort_order' => 1,
            'is_active' => true,
        ]), ['name' => 'مادة المرحلة'], ['name' => 'Stage subject']);
        $subject->forceFill(['educational_stage_id' => $stage->id])->save();

        $this->deleteJson('/api/educational-stages/'.$stage->id)
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertNull(EducationalStage::find($stage->id));
        $this->assertNull(Subject::find($subject->id));
    }

    public function test_teacher_cannot_write_educational_stages(): void
    {
        $this->seedWorld();
        $stage = $this->taxonomy()['stage'];
        Sanctum::actingAs($this->makeUser('teacher'));

        $this->postJson('/api/educational-stages', [
            'translations' => ['ar' => ['name' => 'س']],
            'order' => 3,
        ])->assertForbidden();
        $this->putJson('/api/educational-stages/'.$stage->id, [
            'is_active' => false,
        ])->assertForbidden();
        $this->deleteJson('/api/educational-stages/'.$stage->id)->assertForbidden();
    }

    public function test_create_rejects_legacy_name_fields(): void
    {
        $this->seedWorld();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/educational-stages', [
            'name_ar' => 'ابتدائي',
            'translations' => ['ar' => ['name' => 'ابتدائي']],
            'order' => 2,
        ])->assertUnprocessable()->assertJsonValidationErrors('name_ar');
    }
}
