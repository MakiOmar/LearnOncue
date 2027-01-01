<?php

namespace App\Actions\Courses;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\QuizAttempt;
use App\Services\EnrollmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DeleteLesson
{
    public function __construct(private EnrollmentService $enrollments)
    {
    }

    /**
     * @return string|null The reason the delete was refused.
     */
    public function handle(Lesson $lesson): ?string
    {
        return DB::transaction(function () use ($lesson) {
            Lesson::query()->whereKey($lesson->id)->lockForUpdate()->first(['id']);

            $blockers = array_keys(array_filter([
                'course_delete_blocker_purchases' => $lesson->purchases()->getQuery(),
                'course_delete_blocker_quiz_attempts' => QuizAttempt::query()
                    ->whereHas('quiz', fn (Builder $quiz) => $quiz->where('lesson_id', $lesson->id)),
            ], fn (Builder $query) => $query->exists()));

            if ($blockers !== []) {
                return api_message('cannot_delete_lesson_with_records', [
                    'records' => implode(', ', array_map(fn (string $key) => api_message($key), $blockers)),
                ]);
            }

            $lesson->delete();
            if ($course = Course::find($lesson->course_id)) {
                $this->enrollments->refreshCourseStats($course);
            }

            return null;
        });
    }
}
