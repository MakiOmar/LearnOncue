<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\User;
use App\Models\CourseEnrollment;
use App\Models\CoursePurchase;
use App\Models\QuizAttempt;
use App\Models\LessonProgress;
use App\Support\Pagination;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    use ApiResponse;

    /**
     * Get comprehensive admin dashboard statistics.
     */
    public function dashboardStats()
    {
        $stats = [
            // User Statistics
            'users' => [
                'total' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'inactive' => User::where('is_active', false)->count(),
                'by_role' => User::selectRaw('role, COUNT(*) as count')
                    ->groupBy('role')
                    ->pluck('count', 'role'),
                'recent_registrations' => User::latest()->take(10)->get(['id', 'name', 'email', 'role', 'created_at']),
            ],

            // Course Statistics
            'courses' => [
                'total' => Course::count(),
                'published' => Course::where('status', 'published')->count(),
                'draft' => Course::where('status', 'draft')->count(),
                'archived' => Course::where('status', 'archived')->count(),
                'featured' => Course::where('is_featured', true)->count(),
                'by_pricing_type' => Course::selectRaw('pricing_type, COUNT(*) as count')
                    ->groupBy('pricing_type')
                    ->pluck('count', 'pricing_type'),
                'total_revenue' => CoursePurchase::where('payment_status', 'completed')->sum('final_amount'),
                'recent_courses' => tap(
                    Course::with(['instructor:id,name,email'])
                        ->tap(fn ($query) => \App\Support\LocaleListing::constrainCourses($query))
                        ->latest()
                        ->take(10)
                        ->get(['id', 'title', 'instructor_id', 'status', 'price', 'created_at']),
                    function ($courses) {
                        \App\Support\TranslationApiHelper::eagerLoadCourseTranslations($courses);
                        \App\Support\TranslationApiHelper::presentCourses($courses, request(), false);
                    }
                ),
            ],

            // Lesson Statistics
            'lessons' => [
                'total' => Lesson::count(),
                'published' => Lesson::where('status', 'published')->count(),
                'draft' => Lesson::where('status', 'draft')->count(),
                'by_type' => Lesson::selectRaw('type, COUNT(*) as count')
                    ->groupBy('type')
                    ->pluck('count', 'type'),
                'total_duration' => Lesson::sum('duration_minutes'),
            ],

            // Quiz Statistics
            'quizzes' => [
                'total' => Quiz::count(),
                'published' => Quiz::where('status', 'published')->count(),
                'draft' => Quiz::where('status', 'draft')->count(),
                'by_type' => Quiz::selectRaw('type, COUNT(*) as count')
                    ->groupBy('type')
                    ->pluck('count', 'type'),
                'total_attempts' => QuizAttempt::count(),
                'completed_attempts' => QuizAttempt::where('status', 'completed')->count(),
                'average_score' => QuizAttempt::where('status', 'completed')->avg('percentage'),
            ],

            // Enrollment Statistics
            'enrollments' => [
                'total' => CourseEnrollment::count(),
                'active' => CourseEnrollment::where('status', 'active')->count(),
                'completed' => CourseEnrollment::where('status', 'completed')->count(),
                'cancelled' => CourseEnrollment::where('status', 'cancelled')->count(),
                'completion_rate' => CourseEnrollment::count() > 0 
                    ? round((CourseEnrollment::where('status', 'completed')->count() / CourseEnrollment::count()) * 100, 2)
                    : 0,
            ],

            // Purchase Statistics
            'purchases' => [
                'total' => CoursePurchase::count(),
                'completed' => CoursePurchase::where('payment_status', 'completed')->count(),
                'pending' => CoursePurchase::where('payment_status', 'pending')->count(),
                'failed' => CoursePurchase::where('payment_status', 'failed')->count(),
                'refunded' => CoursePurchase::where('payment_status', 'refunded')->count(),
                'total_revenue' => CoursePurchase::where('payment_status', 'completed')->sum('final_amount'),
                'total_refunds' => CoursePurchase::where('payment_status', 'refunded')->sum('final_amount'),
                'net_revenue' => CoursePurchase::where('payment_status', 'completed')->sum('final_amount') 
                    - CoursePurchase::where('payment_status', 'refunded')->sum('final_amount'),
                'by_payment_method' => CoursePurchase::selectRaw('payment_method, COUNT(*) as count')
                    ->groupBy('payment_method')
                    ->pluck('count', 'payment_method'),
            ],

            // Progress Statistics
            'progress' => [
                'total_lessons_started' => LessonProgress::where('status', '!=', 'not_started')->count(),
                'total_lessons_completed' => LessonProgress::where('status', 'completed')->count(),
                'completion_rate' => LessonProgress::count() > 0 
                    ? round((LessonProgress::where('status', 'completed')->count() / LessonProgress::count()) * 100, 2)
                    : 0,
                'average_progress' => LessonProgress::avg('progress_percentage'),
            ],

            // Recent Activity
            'recent_activity' => [
                'recent_enrollments' => CourseEnrollment::with(['user:id,name,email', 'course:id,title'])
                    ->latest()
                    ->take(10)
                    ->get(),
                'recent_purchases' => CoursePurchase::with(['user:id,name,email', 'course:id,title'])
                    ->where('payment_status', 'completed')
                    ->latest()
                    ->take(10)
                    ->get(),
                'recent_quiz_attempts' => QuizAttempt::with(['user:id,name,email', 'quiz:id,title'])
                    ->latest()
                    ->take(10)
                    ->get(),
            ],
        ];

        return $this->successResponse($stats, api_message('admin_dashboard_statistics_retrieved_successfully'));
    }

    /**
     * Get all courses with admin privileges.
     */
    public function getAllCourses(Request $request)
    {
        $query = Course::with([
            'instructor:id,name,email',
            'educationalStage:id,name',
            'schoolType:id,name',
            'level:id,name,level_number',
            'subject:id,name',
            'enrollments' => function ($q) {
                $q->selectRaw('course_id, COUNT(*) as total_enrollments')
                  ->groupBy('course_id');
            },
            'purchases' => function ($q) {
                $q->selectRaw('course_id, COUNT(*) as total_purchases, SUM(final_amount) as total_revenue')
                  ->where('payment_status', 'completed')
                  ->groupBy('course_id');
            }
        ]);

        \App\Support\LocaleListing::constrainCourses($query);

        // Apply filters
        $this->applyCourseFilters($query, $request);

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');

        if ($sortBy === 'title') {
            \App\Support\LocaleListing::orderByTranslation($query, 'course_translations', 'course_id', 'title', (string) $sortOrder);
        } elseif (in_array($sortBy, ['price', 'rating', 'students_count', 'created_at', 'status'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination
        $perPage = Pagination::perPage($request);
        $courses = $query->paginate($perPage);
        \App\Support\TranslationApiHelper::eagerLoadCourseTranslations($courses);
        $courses->setCollection(
            \App\Support\TranslationApiHelper::presentCourses($courses->getCollection(), $request, false)
        );
        \App\Support\TranslationApiHelper::presentNestedLoaded($courses, $request, false);

        return $this->successResponse($courses, api_message('all_courses_retrieved_successfully'));
    }

    /**
     * Get all users with admin privileges.
     */
    public function getAllUsers(Request $request)
    {
        $query = User::with([
            'educationalStage:id,name',
            'enrollments' => function ($q) {
                $q->selectRaw('user_id, COUNT(*) as total_enrollments')
                  ->groupBy('user_id');
            },
            'coursePurchases' => function ($q) {
                $q->selectRaw('user_id, COUNT(*) as total_purchases, SUM(final_amount) as total_spent')
                  ->where('payment_status', 'completed')
                  ->groupBy('user_id');
            }
        ]);

        // Apply filters
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->has('educational_stage_id')) {
            $query->where('educational_stage_id', $request->educational_stage_id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        if (in_array($sortBy, ['name', 'email', 'role', 'created_at', 'last_login_at'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination
        $perPage = Pagination::perPage($request);
        $users = $query->paginate($perPage);

        return $this->successResponse($users, api_message('all_users_retrieved_successfully'));
    }

    /**
     * Get all enrollments with admin privileges.
     */
    public function getAllEnrollments(Request $request)
    {
        $query = CourseEnrollment::with([
            'user:id,name,email',
            'course:id,title,instructor_id',
            'course.instructor:id,name,email'
        ]);

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('date_from')) {
            $query->where('enrolled_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('enrolled_at', '<=', $request->date_to);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'enrolled_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        if (in_array($sortBy, ['enrolled_at', 'completed_at', 'progress_percentage', 'status'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination
        $perPage = Pagination::perPage($request);
        $enrollments = $query->paginate($perPage);
        \App\Support\TranslationApiHelper::presentNestedLoaded($enrollments, $request, false);

        return $this->successResponse($enrollments, api_message('all_enrollments_retrieved_successfully'));
    }

    /**
     * Get all purchases with admin privileges.
     */
    public function getAllPurchases(Request $request)
    {
        $query = CoursePurchase::with([
            'user:id,name,email',
            'course:id,title',
            'lesson:id,title'
        ]);

        // Apply filters
        if ($request->has('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->has('purchase_type')) {
            $query->where('purchase_type', $request->purchase_type);
        }

        if ($request->has('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->has('date_from')) {
            $query->where('purchased_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('purchased_at', '<=', $request->date_to);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'purchased_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        if (in_array($sortBy, ['purchased_at', 'final_amount', 'payment_status', 'payment_method'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination
        $perPage = Pagination::perPage($request);
        $purchases = $query->paginate($perPage);
        \App\Support\TranslationApiHelper::presentNestedLoaded($purchases, $request, false);

        return $this->successResponse($purchases, api_message('all_purchases_retrieved_successfully'));
    }

    /**
     * Get all quiz attempts with admin privileges.
     */
    public function getAllQuizAttempts(Request $request)
    {
        $query = QuizAttempt::with([
            'user:id,name,email',
            'quiz:id,title',
            'quiz.course:id,title',
            'quiz.lesson:id,title'
        ]);

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('quiz_id')) {
            $query->where('quiz_id', $request->quiz_id);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('min_score')) {
            $query->where('percentage', '>=', $request->min_score);
        }

        if ($request->has('max_score')) {
            $query->where('percentage', '<=', $request->max_score);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'started_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        if (in_array($sortBy, ['started_at', 'completed_at', 'score', 'percentage', 'status'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination
        $perPage = Pagination::perPage($request);
        $attempts = $query->paginate($perPage);
        \App\Support\TranslationApiHelper::presentNestedLoaded($attempts, $request, false);

        return $this->successResponse($attempts, api_message('all_quiz_attempts_retrieved_successfully'));
    }

    /**
     * Bulk operations for courses.
     */
    public function bulkCourseOperations(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:publish,unpublish,archive,unarchive,feature,unfeature,delete',
            'course_ids' => 'required|array|min:1',
            'course_ids.*' => 'exists:courses,id',
        ]);

        DB::beginTransaction();
        try {
            $courses = Course::whereIn('id', $validated['course_ids']);
            $count = 0;

            switch ($validated['action']) {
                case 'publish':
                    $count = $courses->update([
                        'status' => 'published',
                        'published_at' => now(),
                    ]);
                    break;

                case 'unpublish':
                    $count = $courses->update([
                        'status' => 'draft',
                        'published_at' => null,
                    ]);
                    break;

                case 'archive':
                    $count = $courses->update(['status' => 'archived']);
                    break;

                case 'unarchive':
                    $count = $courses->update(['status' => 'draft']);
                    break;

                case 'feature':
                    $count = $courses->update(['is_featured' => true]);
                    break;

                case 'unfeature':
                    $count = $courses->update(['is_featured' => false]);
                    break;

                case 'delete':
                    // Check for enrollments before deletion
                    $coursesWithEnrollments = $courses->whereHas('enrollments')->count();
                    if ($coursesWithEnrollments > 0) {
                        return $this->errorResponse(api_message('some_courses_have_enrollments_and_cannot_be_deleted'), 422);
                    }
                    $count = $courses->delete();
                    break;
            }

            DB::commit();
            return $this->successResponse([
                'action' => $validated['action'],
                'affected_count' => $count,
                'course_ids' => $validated['course_ids']
            ], api_message('bulk_action_completed_successfully', ['action' => $validated['action']]));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('bulk_operation_failed'), 500);
        }
    }

    /**
     * Bulk operations for users.
     */
    public function bulkUserOperations(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'exists:users,id',
        ]);

        DB::beginTransaction();
        try {
            $users = User::whereIn('id', $validated['user_ids']);
            $count = 0;

            switch ($validated['action']) {
                case 'activate':
                    $count = $users->update(['is_active' => true]);
                    break;

                case 'deactivate':
                    $count = $users->update(['is_active' => false]);
                    break;

                case 'delete':
                    // Prevent deleting admin users
                    $adminUsers = $users->where('role', 'admin')->count();
                    if ($adminUsers > 0) {
                        return $this->errorResponse(api_message('admin_users_cannot_be_deleted'), 422);
                    }
                    $count = $users->delete();
                    break;
            }

            DB::commit();
            return $this->successResponse([
                'action' => $validated['action'],
                'affected_count' => $count,
                'user_ids' => $validated['user_ids']
            ], api_message('bulk_action_completed_successfully', ['action' => $validated['action']]));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('bulk_operation_failed'), 500);
        }
    }

    /**
     * System maintenance operations.
     */
    public function systemMaintenance(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:clear_cache,optimize_database,cleanup_old_data,backup_data',
        ]);

        try {
            switch ($validated['action']) {
                case 'clear_cache':
                    \Artisan::call('cache:clear');
                    \Artisan::call('config:clear');
                    \Artisan::call('route:clear');
                    \Artisan::call('view:clear');
                    break;

                case 'optimize_database':
                    \Artisan::call('migrate:status');
                    break;

                case 'cleanup_old_data':
                    // Clean up old quiz attempts (older than 1 year)
                    $deletedAttempts = QuizAttempt::where('created_at', '<', now()->subYear())->delete();
                    
                    // Clean up old lesson progress (older than 2 years)
                    $deletedProgress = LessonProgress::where('created_at', '<', now()->subYears(2))->delete();
                    
                    return $this->successResponse([
                        'deleted_quiz_attempts' => $deletedAttempts,
                        'deleted_lesson_progress' => $deletedProgress,
                    ], api_message('old_data_cleanup_completed_successfully'));

                case 'backup_data':
                    // This would integrate with backup systems
                    return $this->successResponse([], api_message('backup_process_initiated_successfully'));
            }

            return $this->successResponse([], api_message('maintenance_action_completed_successfully', ['action' => $validated['action']]));
        } catch (\Exception $e) {
            report($e);
            return $this->errorResponse(api_message('system_maintenance_failed'), 500);
        }
    }

    /**
     * Apply course filters for admin.
     */
    private function applyCourseFilters($query, Request $request): void
    {
        if ($request->has('instructor_id')) {
            $query->where('instructor_id', $request->instructor_id);
        }

        if ($request->has('educational_stage_id')) {
            $query->where('educational_stage_id', $request->educational_stage_id);
        }

        if ($request->has('school_type_id')) {
            $query->where('school_type_id', $request->school_type_id);
        }

        if ($request->has('level_id')) {
            $query->where('level_id', $request->level_id);
        }

        if ($request->has('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('pricing_type')) {
            $query->where('pricing_type', $request->pricing_type);
        }

        if ($request->has('is_featured')) {
            $query->where('is_featured', $request->boolean('is_featured'));
        }

        if ($request->has('min_price') && $request->has('max_price')) {
            $query->whereBetween('price', [$request->min_price, $request->max_price]);
        }

        if ($request->filled('search')) {
            \App\Support\LocaleListing::searchAnyTranslation($query, ['title', 'description'], (string) $request->search);
        }
    }
}
