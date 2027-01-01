<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Content;
use App\Models\Subject;
use App\Models\EducationalStage;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\Media;
use App\Models\LiveLesson;
use App\Models\CourseEnrollment;
use App\Models\CoursePurchase;
use App\Models\Currency;
use App\Models\PaymentRequest;
use App\Services\AcademicYearService;
use App\Services\QuizGradingService;
use App\Services\StudentDashboardStatsService;
use App\Support\TranslationApiHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ApiResponse;

    public function __construct(private AcademicYearService $years)
    {
    }

    /**
     * Get dashboard statistics for admin.
     */
    public function adminStats(Request $request, QuizGradingService $grading)
    {
        $request->validate(['period' => 'nullable|in:7d,30d,90d']);

        $stats = [
            'total_users' => User::count(),
            'total_students' => User::where('role', 'student')->count(),
            'total_teachers' => User::whereIn('role', ['teacher', 'school_teacher'])->count(),
            'pending_teachers' => User::where('role', 'teacher')->where('approval_status', 'pending')->count(),
            'total_admins' => User::where('role', 'admin')->count(),
            'total_content' => Content::count(),
            'total_courses' => Course::count(),
            'total_lessons' => Lesson::count(),
            'total_quizzes' => Quiz::count(),
            'total_media' => Media::count(),
            'total_live_lessons' => LiveLesson::count(),
            'published_content' => Content::where('status', 'published')->count(),
            'draft_content' => Content::where('status', 'draft')->count(),
            'total_subjects' => Subject::count(),
            'total_stages' => EducationalStage::count(),
            'recent_users' => User::latest()->take(5)->get(['id', 'name', 'email', 'role', 'created_at']),
            'recent_content' => tap(
                Content::with(['subject', 'teacher'])
                    ->tap(fn ($query) => \App\Support\LocaleListing::constrainContent($query))
                    ->latest()
                    ->take(5)
                    ->get(),
                function ($content) use ($request) {
                    \App\Support\TranslationApiHelper::presentContent($content, $request, false);
                    \App\Support\TranslationApiHelper::presentNestedLoaded($content, $request, false);
                }
            ),
            'recent_courses' => tap(
                Course::with(['subject', 'instructor'])
                    ->tap(fn ($query) => \App\Support\LocaleListing::constrainCourses($query))
                    ->latest()
                    ->take(5)
                    ->get(),
                function ($courses) use ($request) {
                    \App\Support\TranslationApiHelper::eagerLoadCourseTranslations($courses);
                    \App\Support\TranslationApiHelper::presentCourses($courses, $request, false);
                    \App\Support\TranslationApiHelper::presentNestedLoaded($courses, $request, false);
                }
            ),
            'media_storage_bytes' => (int) Media::sum('file_size'),
        ] + $this->counts($grading);

        if ($request->filled('period')) {
            $stats += $this->trends((int) $request->input('period'));
        }

        return $this->successResponse($stats, api_message('dashboard_statistics_retrieved_successfully'));
    }

    public function queueCounts(QuizGradingService $grading)
    {
        return $this->successResponse($this->counts($grading), api_message('queue_counts_retrieved_successfully'));
    }

    private function counts(QuizGradingService $grading): array
    {
        return [
            'pending_teacher_approvals' => User::whereIn('role', ['teacher', 'school_teacher'])->where('approval_status', 'pending')->count(),
            'pending_payment_requests' => PaymentRequest::where('status', 'pending')->count(),
            'ungraded_essays' => $grading->whereNeedsReview($grading->essayAttempts())->count(),
            'draft_courses' => Course::where('status', 'draft')->count(),
        ];
    }

    private function trends(int $days): array
    {
        $start = now()->subDays($days - 1)->startOfDay();

        $enrollments = CourseEnrollment::where('enrolled_at', '>=', $start)
            ->selectRaw('DATE(enrolled_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(enrolled_at)')
            ->pluck('total', 'day');

        $requests = PaymentRequest::where('status', 'approved')
            ->whereNull('course_purchase_id')
            ->where('reviewed_at', '>=', $start)
            ->selectRaw('DATE(reviewed_at) as day, SUM(amount) as total')
            ->groupByRaw('DATE(reviewed_at)')
            ->pluck('total', 'day');

        $purchases = CoursePurchase::where('payment_status', 'completed')->where('purchased_at', '>=', $start)
            ->selectRaw('DATE(purchased_at) as day, SUM(final_amount) as total')
            ->groupByRaw('DATE(purchased_at)')
            ->pluck('total', 'day');

        $series = ['enrollments' => [], 'revenue' => []];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i)->toDateString();
            $series['enrollments'][] = ['date' => $day, 'value' => (int) ($enrollments[$day] ?? 0)];
            $series['revenue'][] = ['date' => $day, 'value' => round((float) ($requests[$day] ?? 0) + (float) ($purchases[$day] ?? 0), 2)];
        }

        return [
            'period' => $days.'d',
            'currency' => Currency::defaultCode(),
            'deltas' => [
                'users' => User::where('created_at', '>=', $start)->count(),
                'courses' => Course::where('created_at', '>=', $start)->count(),
                'media' => Media::where('created_at', '>=', $start)->count(),
                'subjects' => Subject::where('created_at', '>=', $start)->count(),
            ],
            'series' => $series,
        ];
    }

    /**
     * Get dashboard statistics for teacher.
     */
    public function teacherStats()
    {
        $user = auth()->user();
        $courseIds = Course::where('instructor_id', $user->id)->pluck('id');

        $stats = [
            'subjects' => $user->subjects()->count(),
            'content' => Content::where('teacher_id', $user->id)->count(),
            'courses' => $courseIds->count(),
            'students' => \App\Models\CourseEnrollment::whereIn('course_id', $courseIds)->distinct('user_id')->count('user_id'),
            'pending_payments' => \App\Models\PaymentRequest::whereIn('course_id', $courseIds)->where('status', 'pending')->count(),
            'views' => 0,
            'recent_content' => tap(
                Content::where('teacher_id', $user->id)
                    ->with(['subject', 'educationalStage'])
                    ->tap(fn ($query) => \App\Support\LocaleListing::constrainContent($query))
                    ->latest()
                    ->take(5)
                    ->get(),
                function ($content) {
                    \App\Support\TranslationApiHelper::presentContent($content, request(), false);
                    \App\Support\TranslationApiHelper::presentNestedLoaded($content, request(), false);
                }
            ),
            'recent_courses' => tap(
                Course::where('instructor_id', $user->id)
                    ->tap(fn ($query) => \App\Support\LocaleListing::constrainCourses($query))
                    ->latest()
                    ->take(5)
                    ->get(),
                function ($courses) {
                    \App\Support\TranslationApiHelper::eagerLoadCourseTranslations($courses);
                    \App\Support\TranslationApiHelper::presentCourses($courses, request(), false);
                }
            ),
        ];

        return $this->successResponse($stats, api_message('teacher_dashboard_statistics_retrieved_successfully'));
    }

    /**
     * Get dashboard statistics for student.
     */
    public function studentStats(StudentDashboardStatsService $studentStats)
    {
        $user = auth()->user();
        $year = $this->years->current();
        $stats = [
            'subjects' => $user->subjects()->count(),
            ...$studentStats->summary($user),
            'recent_courses' => tap(
                $user->enrolledCourses()
                    ->when($year, fn ($q) => $q->where('course_enrollments.academic_year', $year))
                    ->tap(fn ($query) => \App\Support\LocaleListing::constrainCourses($query))
                    ->latest('course_enrollments.created_at')
                    ->take(5)
                    ->get(),
                function ($courses) {
                    TranslationApiHelper::eagerLoadCourseTranslations($courses);
                    TranslationApiHelper::presentCourses($courses, request(), true);
                }
            ),
        ];

        return $this->successResponse($stats, api_message('student_dashboard_statistics_retrieved_successfully'));
    }

    /**
     * Student progress page: same cards as studentStats, plus per-subject rows.
     */
    public function studentProgress(Request $request, StudentDashboardStatsService $studentStats)
    {
        $payload = $studentStats->progress($request->user());
        $subjects = collect($payload['subjects'])->pluck('subject')->filter()->values();
        $stages = collect($payload['subjects'])->pluck('stage')->filter()->unique('id')->values();
        if ($subjects->isNotEmpty()) {
            TranslationApiHelper::presentSubjects($subjects, $request, true);
        }
        if ($stages->isNotEmpty()) {
            TranslationApiHelper::presentEducationalStages($stages, $request, true);
        }
        $presentedSubjects = $subjects->keyBy('id');
        $presentedStages = $stages->keyBy('id');
        $payload['subjects'] = collect($payload['subjects'])->map(function (array $row) use ($presentedSubjects, $presentedStages) {
            $subject = $presentedSubjects->get($row['id']);
            if ($subject) {
                $row['name'] = $subject->name;
            }
            $stage = $row['stage'] ?? null;
            if ($stage) {
                $presentedStage = $presentedStages->get($stage->id) ?? $stage;
                $row['educational_stage'] = ['name' => $presentedStage->name];
            }
            unset($row['subject'], $row['stage']);

            return $row;
        })->all();

        return $this->successResponse($payload, api_message('student_dashboard_statistics_retrieved_successfully'));
    }

    /**
     * Get content statistics by type.
     */
    public function contentStats()
    {
        $stats = [
            'by_status' => [
                'published' => Content::where('status', 'published')->count(),
                'draft' => Content::where('status', 'draft')->count(),
                'archived' => Content::where('status', 'archived')->count(),
            ],
            'by_language' => [
                'arabic' => Content::where('teaching_language', 'arabic')->count(),
                'english' => Content::where('teaching_language', 'english')->count(),
            ],
            'by_education_type' => [
                'k12' => Content::where('education_type', 'k12')->count(),
                'university' => Content::where('education_type', 'university')->count(),
            ],
        ];

        return $this->successResponse($stats, api_message('content_statistics_retrieved_successfully'));
    }

    /**
     * Get user statistics by role.
     */
    public function userStats()
    {
        $stats = [
            'by_role' => [
                'students' => User::where('role', 'student')->count(),
                'teachers' => User::where('role', 'teacher')->count(),
                'admins' => User::where('role', 'admin')->count(),
            ],
            'active_users' => User::where('is_active', true)->count(),
            'inactive_users' => User::where('is_active', false)->count(),
            'recent_registrations' => User::latest()->take(10)->get(['id', 'name', 'email', 'role', 'created_at']),
        ];

        return $this->successResponse($stats, api_message('user_statistics_retrieved_successfully'));
    }
} 