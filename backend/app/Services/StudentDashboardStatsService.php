<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Collection;

class StudentDashboardStatsService
{
    public function __construct(private AcademicYearService $years)
    {
    }

    /**
     * Dashboard cards for the student's current-year enrolments.
     *
     * `completed` is the sum of enrolment `lessons_completed` (published lessons
     * the student finished), not the count of completed courses.
     *
     * `hours` is the planned `duration_minutes` of those completed published
     * lessons, converted to hours. Elapsed watch time is not recorded reliably.
     *
     * `score` is the average `percentage` of the latest completed attempt on
     * each quiz that belongs to those courses. Quizzes with no course and no
     * lesson in those courses are excluded. Unfinished attempts are ignored.
     * A student with no completed attempt reads 0.
     *
     * @return array{enrollments: int, completed: int, hours: float|int, score: float|int}
     */
    public function summary(User $user): array
    {
        $enrollments = $this->currentYearEnrollments($user);
        $courseIds = $enrollments->pluck('course_id')->unique()->values();

        return [
            'enrollments' => $enrollments->count(),
            'completed' => (int) $enrollments->sum('lessons_completed'),
            'hours' => $this->completedLessonHours($user->id, $courseIds),
            'score' => $this->averageScore($user->id, $courseIds),
        ];
    }

    /**
     * Progress page payload using the same year-scoped cards as the dashboard,
     * plus per-subject lesson and quiz figures. There is no assignment model.
     *
     * @return array{
     *     enrollments: int,
     *     completed: int,
     *     hours: float|int,
     *     score: float|int,
     *     total_lessons: int,
     *     subjects: list<array<string, mixed>>
     * }
     */
    public function progress(User $user): array
    {
        $summary = $this->summary($user);
        $enrollments = $this->currentYearEnrollments($user);
        $courseIds = $enrollments->pluck('course_id')->unique()->values();
        $courses = Course::query()
            ->whereIn('id', $courseIds)
            ->with(['subject', 'educationalStage:id,name'])
            ->get()
            ->keyBy('id');

        $latestAttempts = $this->latestCompletedAttempts($user->id, $courseIds);
        $quizzesByCourse = $this->quizCourseMap($latestAttempts);

        $subjects = $enrollments
            ->groupBy(fn (CourseEnrollment $enrollment) => $courses->get($enrollment->course_id)?->subject_id)
            ->filter(fn ($rows, $subjectId) => $subjectId !== null && $subjectId !== '')
            ->map(function (Collection $rows, $subjectId) use ($courses, $latestAttempts, $quizzesByCourse) {
                $subjectCourseIds = $rows->pluck('course_id');
                $subjectAttempts = $latestAttempts->filter(
                    fn (QuizAttempt $attempt) => $subjectCourseIds->contains($quizzesByCourse[$attempt->quiz_id] ?? null)
                );
                $lessonsCompleted = (int) $rows->sum('lessons_completed');
                $totalLessons = (int) $rows->sum('total_lessons');
                $subject = $courses->get($rows->first()->course_id)?->subject;
                $stage = $courses->get($rows->first()->course_id)?->educationalStage;

                return [
                    'id' => (int) $subjectId,
                    'subject' => $subject,
                    'stage' => $stage,
                    'name' => $subject?->name,
                    'educational_stage' => $stage ? ['name' => $stage->name] : null,
                    'lessons_completed' => $lessonsCompleted,
                    'total_lessons' => $totalLessons,
                    'completed_content' => $lessonsCompleted,
                    'total_content' => $totalLessons,
                    'progress_percentage' => $totalLessons > 0
                        ? round(($lessonsCompleted / $totalLessons) * 100, 2)
                        : 0,
                    'quizzes_completed' => $subjectAttempts->count(),
                    'average_score' => $subjectAttempts->isEmpty()
                        ? 0
                        : round((float) $subjectAttempts->avg('percentage'), 2),
                ];
            })
            ->values()
            ->all();

        return $summary + [
            'total_lessons' => (int) $enrollments->sum('total_lessons'),
            'subjects' => $subjects,
        ];
    }

    /**
     * @return Collection<int, CourseEnrollment>
     */
    private function currentYearEnrollments(User $user): Collection
    {
        $year = $this->years->current();

        return CourseEnrollment::query()
            ->where('user_id', $user->id)
            ->when($year, fn ($query) => $query->where('academic_year', $year))
            ->get(['id', 'course_id', 'lessons_completed', 'total_lessons', 'progress_percentage', 'status']);
    }

    /**
     * @param  Collection<int, int|string>  $courseIds
     */
    private function completedLessonHours(int $userId, Collection $courseIds): float|int
    {
        if ($courseIds->isEmpty()) {
            return 0;
        }

        $minutes = (int) Lesson::query()
            ->published()
            ->whereIn('course_id', $courseIds)
            ->whereHas('progress', function ($query) use ($userId) {
                $query->where('user_id', $userId)->where('status', 'completed');
            })
            ->sum('duration_minutes');

        return $minutes > 0 ? round($minutes / 60, 1) : 0;
    }

    /**
     * @param  Collection<int, int|string>  $courseIds
     */
    private function averageScore(int $userId, Collection $courseIds): float|int
    {
        $latest = $this->latestCompletedAttempts($userId, $courseIds);

        return $latest->isEmpty() ? 0 : round((float) $latest->avg('percentage'), 2);
    }

    /**
     * Latest completed attempt per quiz, scoped to the given courses.
     *
     * @param  Collection<int, int|string>  $courseIds
     * @return Collection<int, QuizAttempt>
     */
    private function latestCompletedAttempts(int $userId, Collection $courseIds): Collection
    {
        if ($courseIds->isEmpty()) {
            return collect();
        }

        return QuizAttempt::query()
            ->where('user_id', $userId)
            ->where('status', 'completed')
            ->whereHas('quiz', function ($query) use ($courseIds) {
                $query->where(function ($scope) use ($courseIds) {
                    $scope->whereIn('course_id', $courseIds)
                        ->orWhereHas('lesson', fn ($lesson) => $lesson->whereIn('course_id', $courseIds));
                });
            })
            ->with(['quiz:id,course_id,lesson_id', 'quiz.lesson:id,course_id'])
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get(['id', 'quiz_id', 'percentage', 'completed_at'])
            ->unique('quiz_id')
            ->values();
    }

    /**
     * @param  Collection<int, QuizAttempt>  $attempts
     * @return array<int, int>
     */
    private function quizCourseMap(Collection $attempts): array
    {
        $map = [];
        foreach ($attempts as $attempt) {
            $quiz = $attempt->quiz;
            $courseId = $quiz?->course_id ?: $quiz?->lesson?->course_id;
            if ($courseId) {
                $map[$attempt->quiz_id] = (int) $courseId;
            }
        }

        return $map;
    }
}
