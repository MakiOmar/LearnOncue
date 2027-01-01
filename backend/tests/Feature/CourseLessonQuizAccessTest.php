<?php

namespace Tests\Feature;

use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class CourseLessonQuizAccessTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_public_catalog_is_published_only_and_guest_lesson_access(): void
    {
        $teacher = $this->makeUser('teacher');
        $published = $this->makeCourse($teacher, ['is_featured' => true]);
        $draft = $this->makeCourse($teacher, ['status' => 'draft', 'published_at' => null, 'slug' => 'draft-course']);
        $preview = $this->makeLesson($published, ['is_preview' => true, 'slug' => 'preview-lesson']);
        $paid = $this->makeLesson($published, ['slug' => 'paid-lesson', 'order_index' => 2]);
        $quiz = $this->makeQuiz($published, $paid);

        $this->getJson('/api/courses')->assertOk();
        $ids = collect($this->getJson('/api/courses')->json('data.data'))->pluck('id');
        $this->assertTrue($ids->contains($published->id));
        $this->assertFalse($ids->contains($draft->id));
        $this->getJson('/api/courses/slug/'.$published->slug)->assertOk();
        $this->getJson('/api/courses/slug/'.$draft->slug)->assertStatus(404);
        $this->getJson('/api/courses/featured')->assertOk();
        $this->getJson('/api/courses/related?course_id='.$published->id)->assertOk();

        $this->getJson('/api/lessons/'.$paid->id)->assertStatus(403);
        $this->getJson('/api/quizzes/'.$quiz->id)->assertStatus(403);
        $this->getJson('/api/lessons/'.$preview->id)->assertOk();
    }

    public function test_enrolled_student_can_read_paid_lesson_and_quiz_and_enroll_ignores_user_id(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $other = $this->makeUser('student');
        $free = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0, 'slug' => 'free-course']);
        $paidCourse = $this->makeCourse($teacher, ['slug' => 'paid-course']);
        $paidLesson = $this->makeLesson($paidCourse);
        $quiz = $this->makeQuiz($paidCourse, $paidLesson);

        Sanctum::actingAs($student);
        $this->postJson('/api/courses/'.$free->id.'/enroll', ['user_id' => $other->id])->assertCreated();
        $enrollments = app(\App\Services\EnrollmentService::class);
        $this->assertTrue($enrollments->isEnrolledById($student->id, $free->fresh()));
        $this->assertFalse($enrollments->isEnrolledById($other->id, $free->fresh()));

        $paidCourse->enrollments()->create(['user_id' => $student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $this->getJson('/api/lessons/'.$paidLesson->id)->assertOk();
        $this->getJson('/api/quizzes/'.$quiz->id)->assertOk();
        $this->getJson('/api/courses/enrolled')->assertOk();
        $this->postJson('/api/payments/courses/'.$paidCourse->id.'/purchase', ['payment_method' => 'cash'])->assertNotFound();
        $purchase = \App\Models\CoursePurchase::create([
            'user_id' => $student->id,
            'course_id' => $paidCourse->id,
            'amount' => 100,
            'final_amount' => 100,
            'payment_status' => 'completed',
            'currency' => 'EGP',
        ]);
        $this->postJson('/api/payments/purchases/'.$purchase->id.'/refund', ['reason' => 'no'])->assertNotFound();
    }

    public function test_course_and_lesson_crud_for_owner(): void
    {
        $teacher = $this->makeUser('teacher');
        Sanctum::actingAs($teacher);
        $other = $this->makeUser('teacher');
        $create = $this->postJson('/api/courses', $this->coursePayload($teacher, ['instructor_id' => $other->id]))->assertCreated();
        $courseId = $create->json('data.id');
        $this->assertSame($teacher->id, $create->json('data.instructor_id'));
        $this->assertNotSame('', $create->json('data.slug'));

        $this->getJson('/api/courses/'.$courseId)->assertOk();
        $this->putJson('/api/courses/'.$courseId, ['translations' => ['ar' => ['title' => 'محدث']]])->assertOk();

        $lesson = $this->postJson('/api/courses/'.$courseId.'/lessons', [
            'translations' => ['ar' => ['title' => 'الدرس الأول', 'content' => 'نص']],
            'type' => 'text',
        ])->assertCreated();
        $lessonId = $lesson->json('data.id');
        $this->putJson('/api/courses/'.$courseId.'/lessons/'.$lessonId, ['translations' => ['ar' => ['title' => 'محدث الدرس']]])->assertOk();
        $this->postJson('/api/lessons/reorder/'.$courseId, [
            'lesson_orders' => [['id' => $lessonId, 'order_index' => 1]],
        ]);
        $this->deleteJson('/api/courses/'.$courseId.'/lessons/'.$lessonId)->assertOk();
        $this->deleteJson('/api/courses/'.$courseId)->assertOk();
    }

    public function test_progress_requires_enrollment(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $lesson = $this->makeLesson($course, ['is_free' => true]);
        Sanctum::actingAs($student);
        $this->postJson('/api/lessons/'.$lesson->id.'/progress', ['progress_percentage' => 50])->assertStatus(403);
        $course->enrollments()->create(['user_id' => $student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $this->postJson('/api/lessons/'.$lesson->id.'/progress', ['progress_percentage' => 50])->assertOk();
        $this->postJson('/api/lessons/'.$lesson->id.'/complete')->assertOk();
        $this->getJson('/api/lessons/'.$lesson->id.'/next')->assertOk();
        $this->getJson('/api/lessons/'.$lesson->id.'/previous')->assertOk();
    }

    public function test_quiz_management_attempts_and_max_attempts(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $course->enrollments()->create(['user_id' => $student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);

        Sanctum::actingAs($teacher);
        $quizResponse = $this->postJson('/api/courses/'.$course->id.'/quizzes', [
            'translations' => ['ar' => ['title' => 'اختبار قصير']],
            'type' => 'practice',
            'max_attempts' => 2,
            'passing_score' => 50,
        ])->assertCreated();
        $quizId = $quizResponse->json('data.id');
        $question = $this->postJson('/api/quizzes/'.$quizId.'/questions', [
            'translations' => ['ar' => ['question' => 'سؤال']],
            'type' => 'multiple_choice',
            'points' => 10,
            'order_index' => 1,
            'options' => [
                ['translations' => ['ar' => ['option_text' => 'أ']], 'is_correct' => true, 'order_index' => 1],
                ['translations' => ['ar' => ['option_text' => 'ب']], 'is_correct' => false, 'order_index' => 2],
            ],
        ])->assertCreated();
        $this->putJson('/api/quizzes/'.$quizId, ['translations' => ['ar' => ['title' => 'اختبار محدث']], 'status' => 'published'])->assertOk();

        Sanctum::actingAs($student);
        $this->getJson('/api/quizzes/'.$quizId.'/take')->assertOk();
        $start = $this->postJson('/api/quizzes/'.$quizId.'/start')->assertCreated();
        $attemptId = $start->json('data.id');
        $this->postJson('/api/quizzes/'.$quizId.'/attempts/'.$attemptId.'/autosave', ['answers' => ['1' => 1]])->assertOk();
        $this->postJson('/api/quizzes/'.$quizId.'/attempts/'.$attemptId.'/abandon')->assertOk();
        $start = $this->postJson('/api/quizzes/'.$quizId.'/start');
        $attemptId = $start->json('data.id');
        $optionId = QuizOption::where('question_id', $question->json('data.id'))->where('is_correct', true)->value('id');
        $this->postJson('/api/quizzes/'.$quizId.'/submit', [
            'attempt_id' => $attemptId,
            'answers' => [(string) $question->json('data.id') => $optionId],
        ])->assertOk();
        $this->getJson('/api/quizzes/'.$quizId.'/attempts')->assertOk();
        $this->getJson('/api/quizzes/'.$quizId.'/results')->assertOk();
        $this->postJson('/api/quizzes/'.$quizId.'/start')->assertStatus(403);

        Sanctum::actingAs($teacher);
        $this->deleteJson('/api/quiz-questions/'.$question->json('data.id'))->assertOk();
        $this->deleteJson('/api/quizzes/'.$quizId)->assertStatus(422);
    }
}
