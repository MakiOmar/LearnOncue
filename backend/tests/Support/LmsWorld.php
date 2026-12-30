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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait LmsWorld
{
    protected function seedWorld(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    protected function taxonomy(): array
    {
        $stage = EducationalStage::first() ?: $this->withTranslations(EducationalStage::create([
            'name' => 'المرحلة الابتدائية',
            'age_min' => 6,
            'age_max' => 12,
            'sort_order' => 2,
            'is_active' => true,
            'education_type' => 'k12',
        ]), ['name' => 'المرحلة الابتدائية'], ['name' => 'Primary School']);
        $schoolType = SchoolType::first() ?: $this->withTranslations(SchoolType::create([
            'name' => 'المدارس القومية',
            'category' => 'National',
            'teaching_language' => 'Arabic',
            'is_active' => true,
            'sort_order' => 1,
        ]), ['name' => 'المدارس القومية'], ['name' => 'National Schools']);
        $subject = Subject::first() ?: $this->withTranslations(Subject::create([
            'name' => 'الرياضيات',
            'code' => 'MATH-TEST',
            'sort_order' => 1,
            'is_active' => true,
        ]), ['name' => 'الرياضيات'], ['name' => 'Mathematics']);
        if ($stage && $schoolType && ! $stage->schoolTypes()->where('school_types.id', $schoolType->id)->exists()) {
            $stage->schoolTypes()->attach($schoolType->id);
        }
        $level = Level::query()->first() ?: $this->withTranslations(Level::create([
            'name' => 'المستوى 1',
            'educational_stage_id' => $stage->id,
            'level_number' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]), ['name' => 'المستوى 1'], ['name' => 'Level 1']);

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
        $translations = $overrides['translations'] ?? null;
        unset($overrides['translations'], $overrides['title_ar'], $overrides['title_en']);

        $course = Course::create(array_merge([
            'title' => 'دورة تجريبية',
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

        return $this->withTranslations(
            $course,
            ['title' => $course->title, 'description' => $course->description],
            ['title' => $course->title, 'description' => $course->description],
            $translations,
        );
    }

    protected function makeLesson(Course $course, array $overrides = []): Lesson
    {
        $translations = $overrides['translations'] ?? null;
        unset($overrides['translations'], $overrides['title_ar'], $overrides['title_en']);

        $lesson = Lesson::create(array_merge([
            'title' => 'درس',
            'slug' => 'lesson-'.Str::random(8),
            'course_id' => $course->id,
            'type' => 'text',
            'content' => 'محتوى',
            'status' => 'published',
            'published_at' => now(),
            'is_published' => true,
            'is_preview' => false,
            'is_free' => false,
            'order_index' => 1,
        ], $overrides));

        return $this->withTranslations(
            $lesson,
            ['title' => $lesson->title, 'description' => $lesson->description, 'content' => $lesson->content],
            ['title' => $lesson->title, 'description' => $lesson->description, 'content' => $lesson->content],
            $translations,
        );
    }

    protected function makeQuiz(Course $course, ?Lesson $lesson = null, array $overrides = []): Quiz
    {
        $translations = $overrides['translations'] ?? null;
        unset($overrides['translations'], $overrides['title_ar'], $overrides['title_en']);

        $quiz = Quiz::create(array_merge([
            'title' => 'اختبار',
            'course_id' => $course->id,
            'lesson_id' => $lesson?->id,
            'type' => 'practice',
            'status' => 'published',
            'published_at' => now(),
            'passing_score' => 60,
            'max_attempts' => 2,
        ], $overrides));

        return $this->withTranslations(
            $quiz,
            ['title' => $quiz->title, 'description' => $quiz->description],
            ['title' => $quiz->title, 'description' => $quiz->description],
            $translations,
        );
    }

    protected function coursePayload(User $teacher, array $overrides = []): array
    {
        $tax = $this->taxonomy();

        return array_merge([
            'translations' => [
                'ar' => ['title' => 'عنوان عربي'],
                'en' => ['title' => 'Arabic title'],
            ],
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

    /**
     * @param  array<string, mixed>  $arabic
     * @param  array<string, mixed>  $english
     * @param  array<string, array<string, mixed>>|null  $override
     */
    protected function withTranslations(Model $model, array $arabic, array $english, ?array $override = null): Model
    {
        if (is_array($override)) {
            foreach ($override as $locale => $fields) {
                $model->translations()->updateOrCreate(['locale' => $locale], $fields);
            }

            return $model;
        }

        $model->translations()->updateOrCreate(['locale' => 'ar'], $arabic);
        $model->translations()->updateOrCreate(['locale' => 'en'], $english);

        return $model;
    }
}
