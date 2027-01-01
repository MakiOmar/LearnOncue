<?php

namespace Tests\Feature;

use App\Models\SchoolType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class SchoolTypeApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_public_list_keeps_the_envelope_and_omits_admin_translations(): void
    {
        $this->seedWorld();

        $response = $this->getJson('/api/school-types')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    [
                        'id',
                        'name',
                        'category',
                        'teaching_language',
                        'is_active',
                        'sort_order',
                        'created_at',
                        'updated_at',
                        'translation' => [
                            'requested_locale',
                            'resolved_locale',
                            'is_fallback',
                            'is_missing',
                            'available_locales',
                            'name',
                            'description',
                        ],
                        'description',
                    ],
                ],
            ]);

        $this->assertArrayNotHasKey('translations', $response->json('data.0'));
        $this->assertArrayNotHasKey('data', $response->json('data.0'));
    }

    public function test_admin_list_and_show_include_the_translations_map(): void
    {
        $this->seedWorld();
        $schoolType = $this->taxonomy()['schoolType'];
        Sanctum::actingAs($this->makeUser('admin'));

        $list = $this->getJson('/api/school-types')->assertOk();
        $this->assertIsArray($list->json('data.0.translations'));
        $this->assertArrayHasKey('ar', $list->json('data.0.translations'));

        $show = $this->getJson('/api/school-types/'.$schoolType->id)->assertOk();
        $show->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $schoolType->id);
        $this->assertIsArray($show->json('data.translations'));
        $this->assertArrayNotHasKey('data', $show->json('data'));
    }

    public function test_admin_can_create_update_and_delete_a_school_type(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));

        $created = $this->postJson('/api/school-types', [
            'translations' => [
                'ar' => ['name' => 'تجريبي', 'description' => 'وصف'],
                'en' => ['name' => 'Trial', 'description' => 'Notes'],
            ],
            'sort_order' => null,
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'تجريبي')
            ->assertJsonPath('data.sort_order', 0);

        $id = $created->json('data.id');
        $this->assertIsArray($created->json('data.translations'));

        $this->putJson("/api/school-types/{$id}", [
            'translations' => [
                'ar' => ['name' => 'محدث'],
                'en' => ['name' => 'Updated'],
            ],
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'محدث')
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson("/api/school-types/{$id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['success', 'message', 'data']);
        $this->assertNull(SchoolType::find($id));
    }

    public function test_delete_rejects_a_school_type_that_still_has_stages(): void
    {
        $this->seedWorld();
        $schoolType = $this->taxonomy()['schoolType'];
        Sanctum::actingAs($this->makeUser('admin'));

        $this->deleteJson('/api/school-types/'.$schoolType->id)
            ->assertStatus(400)
            ->assertJsonPath('success', false);
        $this->assertNotNull(SchoolType::find($schoolType->id));
    }

    public function test_teacher_cannot_write_school_types(): void
    {
        $this->seedWorld();
        $schoolType = $this->taxonomy()['schoolType'];
        Sanctum::actingAs($this->makeUser('teacher'));

        $this->postJson('/api/school-types', [
            'translations' => ['ar' => ['name' => 'س']],
        ])->assertForbidden();
        $this->putJson('/api/school-types/'.$schoolType->id, [
            'is_active' => false,
        ])->assertForbidden();
        $this->deleteJson('/api/school-types/'.$schoolType->id)->assertForbidden();
    }
}
