<?php

namespace Tests\Support;

use App\Models\Course;
use App\Models\EducationalStage;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Quiz;
use App\Models\SchoolType;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Str;

trait LmsWorld
{
    protected function seedWorld(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    protected function taxonomy(): array
    {
        $stage = EducationalStage::first();
        $schoolType = SchoolType::first();
        $subject = Subject::first();
        if ($stage && $schoolType && ! $stage->schoolTypes()->where('school_types.id', $schoolType->id)->exists()) {
            $stage->schoolTypes()->attach($schoolType->id);
        }
        $level = Level::query()->first() ?: Level::create([
            'name' => 'Level 1',
            'name_ar' => 'المستوى 1',
            'name_en' => 'Level 1',
            'educational_stage_id' => $stage->id,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return compact('stage', 'schoolType', 'subject', 'level');
    }

    protected function makeUser(string $role, array $overrides = []): User
    {
        $defaults = [
            'role' => $role,
            'approval_status' => $role === 'teacher' ? 'approved' : 'approved',
            'is_active' => true,
        ];

        if ($role === 'student') {
            $tax = $this->taxonomy();
            $defaults['educational_stage_id'] = $tax['stage']->id;
            $defaults['level_id'] = $tax['level']->id;
            $defaults['level_confirmed_year'] = '2026/2027';
            $defaults['phone'] = '01012345678';
        }

        return User::factory()->create(array_merge($defaults, $overrides));
    }

    protected function makeCourse(User $teacher, array $overrides = []): Course
    {
        $tax = $this->taxonomy();

        return Course::create(array_merge([
            'title' => 'دورة تجريبية',
            'title_ar' => 'دورة تجريبية',
            'slug' => 'course-'.Str::random(8),
            'instructor_id' => $teacher->id,
            'educational_stage_id' => $tax['stage']->id,
            'school_type_id' => $tax['schoolType']->id,
            'level_id' => $tax['level']->id,
            'subject_id' => $tax['subject']->id,
            'language_code' => 'ar',
            'price' => 100,
            'pricing_type' => 'paid',
            'status' => 'published',
            'published_at' => now(),
        ], $overrides));
    }

    protected function makeLesson(Course $course, array $overrides = []): Lesson
    {
        return Lesson::create(array_merge([
            'title' => 'درس',
            'slug' => 'lesson-'.Str::random(8),
            'course_id' => $course->id,
            'type' => 'text',
            'content' => 'محتوى',
            'status' => 'published',
            'published_at' => now(),
            'is_preview' => false,
            'is_free' => false,
            'order_index' => 1,
        ], $overrides));
    }

    protected function makeQuiz(Course $course, ?Lesson $lesson = null, array $overrides = []): Quiz
    {
        return Quiz::create(array_merge([
            'title' => 'اختبار',
            'course_id' => $course->id,
            'lesson_id' => $lesson?->id,
            'type' => 'practice',
            'status' => 'published',
            'published_at' => now(),
            'passing_score' => 60,
            'max_attempts' => 2,
        ], $overrides));
    }

    protected function coursePayload(User $teacher, array $overrides = []): array
    {
        $tax = $this->taxonomy();

        return array_merge([
            'title' => 'عنوان عربي',
            'title_ar' => 'عنوان عربي',
            'educational_stage_id' => $tax['stage']->id,
            'school_type_id' => $tax['schoolType']->id,
            'level_id' => $tax['level']->id,
            'subject_id' => $tax['subject']->id,
            'language_code' => 'ar',
            'price' => 0,
            'pricing_type' => 'free',
            'status' => 'draft',
            'instructor_id' => $teacher->id,
        ], $overrides);
    }
}
