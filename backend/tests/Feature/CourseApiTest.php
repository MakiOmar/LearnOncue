<?php

namespace Tests\Feature;

use App\Models\Level;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class CourseApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_public_list_keeps_the_envelope_pagination_and_course_keys(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $this->makeCourse($teacher);

        $response = $this->getJson('/api/courses')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'current_page',
                    'data' => [
                        [
                            'id',
                            'title',
                            'slug',
                            'status',
                            'instructor',
                            'educational_stage',
                            'school_type',
                            'level',
                            'subject',
                        ],
                    ],
                    'per_page',
                    'total',
                ],
            ]);

        $this->assertArrayNotHasKey('data', $response->json('data.data.0'));
        $this->assertArrayNotHasKey('meta', $response->json('data'));
    }

    public function test_featured_related_and_show_keep_course_keys_without_resource_wrapping(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, ['is_featured' => true]);
        $this->makeCourse($teacher, ['slug' => 'related-course']);

        $featured = $this->getJson('/api/courses/featured')->assertOk();
        $featured->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $course->id);
        $this->assertArrayNotHasKey('data', $featured->json('data.0'));

        $related = $this->getJson('/api/courses/related?course_id='.$course->id)->assertOk();
        $related->assertJsonPath('success', true);
        $this->assertIsArray($related->json('data'));
        $this->assertArrayNotHasKey('current_page', $related->json('data'));

        $show = $this->getJson('/api/courses/'.$course->id)->assertOk();
        $show->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $course->id)
            ->assertJsonPath('data.slug', $course->slug);
        $this->assertArrayHasKey('lessons', $show->json('data'));
        $this->assertArrayNotHasKey('data', $show->json('data'));
    }

    public function test_teacher_can_create_and_update_a_course_with_the_same_payload_keys(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        Sanctum::actingAs($teacher);

        $created = $this->postJson('/api/courses', $this->coursePayload($teacher))->assertCreated();
        $created->assertJsonPath('success', true)
            ->assertJsonPath('data.instructor_id', $teacher->id);
        $this->assertArrayHasKey('slug', $created->json('data'));
        $this->assertArrayNotHasKey('data', $created->json('data'));

        $id = $created->json('data.id');
        $this->putJson('/api/courses/'.$id, [
            'translations' => ['ar' => ['title' => 'محدث']],
        ])->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.title', 'محدث');
    }

    public function test_stage_or_level_change_is_blocked_while_an_open_payment_exists(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher);
        $otherLevel = $this->withTranslations(Level::create([
            'name' => 'المستوى 2',
            'educational_stage_id' => $course->educational_stage_id,
            'level_number' => 2,
            'sort_order' => 2,
            'is_active' => true,
        ]), ['name' => 'المستوى 2'], ['name' => 'Level 2']);

        $payment = Payment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'academic_year' => '2026/2027',
            'gateway' => 'fawry',
            'merchant_ref_num' => 'lock-ref-1',
            'amount' => 150,
            'currency' => 'EGP',
            'status' => 'pending',
            'open_slot' => Payment::OPEN_SLOT,
        ]);

        Sanctum::actingAs($teacher);
        $this->putJson('/api/courses/'.$course->id, ['level_id' => $otherLevel->id])
            ->assertStatus(422)
            ->assertJsonPath('message', api_message('stage_and_level_cannot_change_while_current_year_enrollments_or_unpaid_invoices_exist'));

        $payment->markTerminal('cancelled');

        $this->putJson('/api/courses/'.$course->id, ['level_id' => $otherLevel->id])
            ->assertOk()
            ->assertJsonPath('data.level_id', $otherLevel->id);
    }
}
