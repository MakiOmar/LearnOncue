<?php

namespace Tests\Feature;

use App\Models\Level;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class LevelApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_public_list_keeps_the_envelope_and_omits_admin_translations(): void
    {
        $this->seedWorld();
        $this->taxonomy();

        $response = $this->getJson('/api/levels')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    [
                        'id',
                        'name',
                        'educational_stage_id',
                        'level_number',
                        'sort_order',
                        'is_active',
                        'created_at',
                        'updated_at',
                        'educational_stage',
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
        $byStage = $this->getJson('/api/levels/by-stage/'.$stageId)->assertOk();
        $byStage->assertJsonPath('success', true);
        $this->assertIsArray($byStage->json('data'));
        $this->assertArrayNotHasKey('data', $byStage->json('data.0'));
    }

    public function test_admin_list_and_show_include_the_translations_map(): void
    {
        $this->seedWorld();
        $level = $this->taxonomy()['level'];
        Sanctum::actingAs($this->makeUser('admin'));

        $list = $this->getJson('/api/levels')->assertOk();
        $this->assertIsArray($list->json('data.0.translations'));
        $this->assertArrayHasKey('ar', $list->json('data.0.translations'));

        $show = $this->getJson('/api/levels/'.$level->id)->assertOk();
        $show->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $level->id);
        $this->assertIsArray($show->json('data.translations'));
        $this->assertArrayNotHasKey('data', $show->json('data'));
    }

    public function test_admin_can_create_update_and_delete_a_level(): void
    {
        $this->seedWorld();
        $stage = $this->taxonomy()['stage'];
        Sanctum::actingAs($this->makeUser('admin'));

        $created = $this->postJson('/api/levels', [
            'translations' => [
                'ar' => ['name' => 'تجريبي'],
                'en' => ['name' => 'Trial'],
            ],
            'educational_stage_id' => $stage->id,
            'level_number' => 8,
            'sort_order' => 8,
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'تجريبي')
            ->assertJsonPath('data.level_number', 8)
            ->assertJsonPath('data.educational_stage.id', $stage->id);

        $id = $created->json('data.id');

        $this->putJson("/api/levels/{$id}", [
            'translations' => [
                'ar' => ['name' => 'محدث'],
                'en' => ['name' => 'Updated'],
            ],
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'محدث')
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson("/api/levels/{$id}")
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertNull(Level::find($id));
    }

    public function test_create_rejects_a_duplicate_level_number_in_the_same_stage(): void
    {
        $this->seedWorld();
        $level = $this->taxonomy()['level'];
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/levels', [
            'translations' => ['ar' => ['name' => 'مكرر']],
            'educational_stage_id' => $level->educational_stage_id,
            'level_number' => $level->level_number,
        ], ['Accept-Language' => 'ar'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.level_number.0', 'رقم المستوى مستخدم بالفعل في هذه المرحلة التعليمية.');
    }

    public function test_delete_rejects_a_level_that_still_has_courses(): void
    {
        $this->seedWorld();
        $level = $this->taxonomy()['level'];
        $this->makeCourse($this->makeUser('teacher'));
        Sanctum::actingAs($this->makeUser('admin'));

        $this->deleteJson('/api/levels/'.$level->id)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertNotNull(Level::find($level->id));
    }

    public function test_teacher_cannot_write_levels(): void
    {
        $this->seedWorld();
        $level = $this->taxonomy()['level'];
        Sanctum::actingAs($this->makeUser('teacher'));

        $this->postJson('/api/levels', [
            'translations' => ['ar' => ['name' => 'س']],
            'educational_stage_id' => $level->educational_stage_id,
            'level_number' => 7,
        ])->assertForbidden();
        $this->putJson('/api/levels/'.$level->id, [
            'is_active' => false,
        ])->assertForbidden();
        $this->deleteJson('/api/levels/'.$level->id)->assertForbidden();
        $this->postJson('/api/levels/delete-multiple', ['ids' => [$level->id]])->assertForbidden();
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $this->getJson('/api/levels?educational_stage_id=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('educational_stage_id');
    }
}
