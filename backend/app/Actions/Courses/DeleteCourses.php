<?php

namespace App\Actions\Courses;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CoursePurchase;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Models\QuizAttempt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DeleteCourses
{
    /**
     * Delete every course, or none when one of them holds money, enrollment, or grade records.
     *
     * @param  Collection<int, Course>  $courses
     * @return string|null The reason the delete was refused.
     */
    public function handle(Collection $courses): ?string
    {
        $ids = $courses->pluck('id')->all();

        return DB::transaction(function () use ($courses, $ids) {
            Course::query()->whereIn('id', $ids)->lockForUpdate()->get(['id']);

            $blockers = array_keys(array_filter([
                'course_delete_blocker_enrollments' => CourseEnrollment::query()->whereIn('course_id', $ids),
                'course_delete_blocker_purchases' => CoursePurchase::query()->where(fn (Builder $q) => $q
                    ->whereIn('course_id', $ids)
                    ->orWhereHas('lesson', fn (Builder $lesson) => $lesson->whereIn('course_id', $ids))),
                'course_delete_blocker_payments' => Payment::query()->whereIn('course_id', $ids),
                'course_delete_blocker_payment_requests' => PaymentRequest::query()->whereIn('course_id', $ids),
                'course_delete_blocker_quiz_attempts' => QuizAttempt::query()->whereHas('quiz', fn (Builder $quiz) => $quiz
                    ->where(fn (Builder $q) => $q
                        ->whereIn('course_id', $ids)
                        ->orWhereHas('lesson', fn (Builder $lesson) => $lesson->whereIn('course_id', $ids)))),
            ], fn (Builder $query) => $query->exists()));

            if ($blockers !== []) {
                return api_message('cannot_delete_course_with_records', [
                    'records' => implode(', ', array_map(fn (string $key) => api_message($key), $blockers)),
                ]);
            }

            $courses->each(fn (Course $course) => $course->delete());

            return null;
        });
    }
}
