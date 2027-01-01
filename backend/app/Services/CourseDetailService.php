<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CoursePurchase;
use App\Models\LessonProgress;
use App\Models\PaymentRequest;
use App\Support\LocaleListing;
use App\Support\RoleHelper;
use App\Support\TranslationApiHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CourseDetailService
{
    public function __construct(
        private AcademicYearService $years,
        private EnrollmentService $enrollments,
        private EntityTranslationPresenter $presenter,
        private LessonAccessService $access,
    ) {
    }

    public function canView(Request $request, Course $course): bool
    {
        $user = $request->user('sanctum') ?? $request->user();

        if ($this->access->canManageCourse($user, $course)) {
            return true;
        }

        if ($user && $this->access->isEnrolled($user, $course) && $course->isPublished()) {
            return true;
        }

        if (RoleHelper::isStudent($user)) {
            return $this->access->studentCourseVisible($user, $course);
        }

        return $course->isPubliclyListed();
    }

    public function missingLocale(Request $request, Course $course): bool
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (TranslationApiHelper::canManageCourse($request, $course)) {
            return false;
        }
        if ($user && $this->enrollments->isEnrolledById((int) $user->id, $course)) {
            return false;
        }

        return ! LocaleListing::courseHasLocale($course);
    }

    public function present(Request $request, Course $course): void
    {
        $manager = TranslationApiHelper::canManageCourse($request, $course);
        $instructorColumns = $manager ? 'instructor:id,name,email,profile_image' : 'instructor:id,name,profile_image';

        $course->load([
            $instructorColumns,
            'educationalStage:id,name',
            'schoolType:id,name',
            'level:id,name,level_number',
            'subject:id,name',
            'language:code,name,native_name,is_rtl',
            'educationalPaths:id,name,educational_stage_id',
            'lessons' => function ($query) use ($manager) {
                $query->orderBy('order_index');
                if (! $manager) {
                    $query->published()->select([
                        'id', 'course_id', 'title', 'description',
                        'slug', 'type', 'duration_minutes', 'order_index', 'is_preview', 'is_free', 'is_published', 'status',
                    ]);
                }
            },
            'quizzes' => function ($query) use ($manager) {
                if (! $manager) {
                    $query->published()->select([
                        'id', 'course_id', 'lesson_id', 'title', 'type', 'status', 'time_limit_minutes', 'passing_score',
                    ]);
                }
            },
        ]);

        $year = $this->years->current();
        $course->loadCount(['enrollments as active_enrollments_count' => function ($query) use ($year) {
            $query->whereIn('status', ['active', 'completed'])
                ->when($year, fn ($inner) => $inner->where('academic_year', $year));
        }]);
        $course->setAttribute(
            'lessons_duration_minutes',
            (int) $course->lessons->sum('duration_minutes'),
        );
        if ($course->instructor) {
            $course->instructor->setAttribute(
                'courses_count',
                Course::query()->publiclyListed()->where('instructor_id', $course->instructor_id)->count(),
            );
        }

        $adminExact = TranslationApiHelper::canManageCourse($request, $course);
        $forPublic = ! $adminExact;
        $locales = $this->presenter->localesToEagerLoadForLearning(collect([$course]));
        if ($locales !== []) {
            $course->load(['translations' => fn ($query) => $query->whereIn('locale', $locales)]);
            if ($course->relationLoaded('lessons')) {
                $course->lessons->load(['translations' => fn ($query) => $query->whereIn('locale', $locales)]);
            }
        }

        $this->presenter->attachCourseTranslation($course, $adminExact, $forPublic);
        if ($course->relationLoaded('lessons')) {
            $course->setRelation('lessons', $course->lessons->map(function ($lesson) use ($course, $adminExact, $forPublic) {
                $presented = $this->presenter->attachLessonTranslation($lesson, $course->language_code, $adminExact, $forPublic);

                return $adminExact ? $presented : $presented->hideBodyFields();
            }));
        }

        TranslationApiHelper::presentCourseNestedRelations($course, $request, $adminExact, $forPublic);

        $viewer = $request->user('sanctum') ?? $request->user();
        $fullAccess = $this->access->hasFullAccess($viewer, $course);
        $course->setAttribute('has_access', $fullAccess);
        $course->lessons->each(fn ($lesson) => $lesson->setAttribute('can_access', $fullAccess || (bool) $lesson->is_preview));
        if ($viewer && $course->relationLoaded('lessons')) {
            $progressByLesson = LessonProgress::query()
                ->where('user_id', $viewer->id)
                ->whereIn('lesson_id', $course->lessons->pluck('id'))
                ->get()
                ->keyBy('lesson_id');
            $course->lessons->each(function ($lesson) use ($progressByLesson) {
                $progress = $progressByLesson->get($lesson->id);
                $lesson->setAttribute('user_progress', $progress);
                $lesson->setAttribute('completed', $progress?->status === 'completed');
            });
        }

        $pending = null;
        if ($viewer && RoleHelper::isStudent($viewer) && ! $fullAccess) {
            $pending = PaymentRequest::query()
                ->where('user_id', $viewer->id)
                ->where('course_id', $course->id)
                ->when($year, fn ($query) => $query->where('academic_year', $year))
                ->where('status', 'pending')
                ->latest('id')
                ->first(['id', 'status', 'payment_method', 'amount', 'created_at']);
        }
        $course->setAttribute('pending_payment_request', $pending);

        if ($viewer && $fullAccess) {
            $this->attachEnrollmentProgress(collect([$course]), $viewer);
        }
    }

    public function attachEnrollmentProgress(Collection $courses, $user): void
    {
        $courseIds = $courses->pluck('id')->filter()->values();
        if ($courseIds->isEmpty()) {
            return;
        }

        $year = $this->years->current();
        $enrollments = CourseEnrollment::query()
            ->where('user_id', $user->id)
            ->whereIn('course_id', $courseIds)
            ->when($year, fn ($query) => $query->where('academic_year', $year))
            ->get()
            ->keyBy('course_id');
        $startedCourseIds = LessonProgress::query()
            ->where('user_id', $user->id)
            ->whereHas('lesson', fn ($query) => $query->whereIn('course_id', $courseIds))
            ->with('lesson:id,course_id')
            ->get()
            ->pluck('lesson.course_id')
            ->unique();
        $paidCourseIds = CoursePurchase::query()
            ->where('user_id', $user->id)
            ->whereIn('course_id', $courseIds)
            ->where('payment_status', 'completed')
            ->when($year, fn ($query) => $query->where('academic_year', $year))
            ->pluck('course_id');

        foreach ($courses as $course) {
            $enrollment = $enrollments->get($course->id);
            if (! $enrollment) {
                continue;
            }
            $course->setAttribute('progress_percentage', (float) $enrollment->progress_percentage);
            $course->setAttribute('lessons_completed', (int) $enrollment->lessons_completed);
            $course->setAttribute('total_lessons', (int) $enrollment->total_lessons);
            $course->setAttribute('enrollment', [
                'status' => $enrollment->status,
                'progress_percentage' => (float) $enrollment->progress_percentage,
                'lessons_completed' => (int) $enrollment->lessons_completed,
                'total_lessons' => (int) $enrollment->total_lessons,
                'enrolled_at' => $enrollment->enrolled_at,
                'last_accessed_at' => $enrollment->last_accessed_at,
            ]);
            $course->setAttribute(
                'payment_approved_unopened',
                $paidCourseIds->contains($course->id)
                    && $enrollment->last_accessed_at === null
                    && ! $startedCourseIds->contains($course->id)
            );
        }
    }
}
