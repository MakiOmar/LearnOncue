<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Traits\ApiResponse;
use App\Rules\EducationalStageBelongsToSchoolType;
use App\Jobs\CancelUnpaidCoursePaymentsJob;
use App\Models\Level;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Services\AcademicYearService;
use App\Services\EnrollmentService;
use App\Services\LessonAccessService;
use App\Services\StudentCatalogService;
use App\Support\CourseOutline;
use App\Support\RoleHelper;
use App\Support\Slug;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the courses.
     */
    public function index(Request $request)
    {
        $query = Course::with([
            'instructor:id,name,profile_image',
            'educationalStage:id,name,name_ar,name_en',
            'schoolType:id,name,name_ar,name_en',
            'level:id,name,name_ar,name_en,level_number',
            'subject:id,name,name_ar,name_en',
            'language:code,name,native_name,is_rtl'
        ]);

        $user = $request->user('sanctum');
        $catalog = app(StudentCatalogService::class);
        if (RoleHelper::isStudent($user) && app(AcademicYearService::class)->current() === null) {
            return $this->errorResponse('Current academic year is not configured.', 422);
        }

        if (! RoleHelper::isAdmin($user)) {
            if (RoleHelper::isTeacher($user) && $request->boolean('mine')) {
                $query->where('instructor_id', $user->id);
            } else {
                $query->published();
            }
        }

        if ($catalog->shouldScope($user)) {
            $catalog->applyStudentScope($query, $user);
        }

        // Filters - only apply if value is not null/empty
        if ($request->filled('instructor_id')) {
            $query->where('instructor_id', $request->instructor_id);
        }

        if ($request->filled('educational_stage_id') && ! $catalog->shouldScope($user)) {
            $query->where('educational_stage_id', $request->educational_stage_id);
        }

        if ($request->filled('school_type_id')) {
            $query->where('school_type_id', $request->school_type_id);
        }

        if ($request->filled('level_id') && ! $catalog->shouldScope($user)) {
            $query->where('level_id', $request->level_id);
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('status') && (RoleHelper::isAdmin($user) || (RoleHelper::isTeacher($user) && $request->boolean('mine')))) {
            $query->where('status', $request->status);
        }

        if ($request->filled('pricing_type')) {
            $query->where('pricing_type', $request->pricing_type);
        }

        if ($request->filled('is_featured')) {
            $query->where('is_featured', $request->boolean('is_featured'));
        }

        if ($request->filled('language_code')) {
            $query->where('language_code', $request->language_code);
        }

        if ($request->filled('min_price') && $request->filled('max_price')) {
            $query->whereBetween('price', [$request->min_price, $request->max_price]);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('title_ar', 'like', "%{$search}%")
                  ->orWhere('title_en', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('enrolled')) {
            $user = $request->user('sanctum') ?? $request->user();
            if (!$user) {
                return $this->errorResponse('Authentication required to view enrolled courses', 401);
            }
            $year = app(AcademicYearService::class)->current();
            $query->whereHas('enrollments', function ($q) use ($user, $year) {
                $q->where('user_id', $user->id)
                    ->whereIn('status', ['active', 'completed'])
                    ->when($year, fn ($inner) => $inner->where('academic_year', $year));
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        if (in_array($sortBy, ['title', 'price', 'rating', 'students_count', 'created_at'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination
        $perPage = min(max((int) $request->get('per_page', 15), 1), 50);
        $courses = $query->paginate($perPage);

        // For public listings, exclude description fields to reduce payload
        if ($request->get('exclude_description', false)) {
            $courses->getCollection()->transform(function ($course) {
                unset($course->description);
                unset($course->html_description);
                return $course;
            });
        }

        $response = $this->successResponse($courses, 'Courses retrieved successfully');
        if (RoleHelper::isStudent($user)) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }

    /**
     * List courses the authenticated user is enrolled in.
     */
    public function enrolledIndex(Request $request)
    {
        $request->merge(['enrolled' => true]);

        return $this->index($request);
    }

    /**
     * Store a newly created course.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'slug' => 'nullable|string|max:255|unique:courses,slug',
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'cover_image' => 'nullable|string',
            'instructor_id' => 'nullable|exists:users,id',
            'educational_stage_id' => ['required', 'exists:educational_stages,id', new EducationalStageBelongsToSchoolType($request->school_type_id)],
            'school_type_id' => 'required|exists:school_types,id',
            'level_id' => 'required|exists:levels,id',
            'subject_id' => 'required|exists:subjects,id',
            'language_code' => 'required|exists:site_languages,code',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'pricing_type' => 'required|in:free,paid',
            'checkout_methods' => 'nullable|in:manual,fawry,both',
            'status' => 'nullable|in:draft,published,archived',
            'duration_hours' => 'nullable|integer|min:0',
            'is_featured' => 'boolean',
            'is_certificate_available' => 'boolean',
            'certificate_template' => 'nullable|string',
            'tags' => 'nullable|array',
            'prerequisites' => 'nullable|array',
            'learning_objectives' => 'nullable|array',
            'target_audience' => 'nullable|array',
            'faqs' => 'nullable|array',
            'faqs.*.question' => 'nullable|string',
            'faqs.*.answer' => 'nullable|string',
            'seo' => 'nullable|array',
            'seo.meta_title' => 'nullable|string|max:255',
            'seo.meta_description' => 'nullable|string|max:500',
            'seo.meta_keywords' => 'nullable|string|max:500',
            'seo.og_title' => 'nullable|string|max:255',
            'seo.og_description' => 'nullable|string|max:500',
            'seo.og_image' => 'nullable|string|max:500',
            'settings' => 'nullable|array',
            'settings.max_students' => 'nullable|integer|min:0',
            'settings.auto_enroll' => 'nullable|boolean',
            'settings.require_approval' => 'nullable|boolean',
            'settings.access_duration' => 'nullable|integer|min:0',
            'settings.access_duration_unit' => 'nullable|in:days,months,years',
            'settings.drip_content' => 'nullable|boolean',
            'settings.completion_percentage' => 'nullable|integer|min:0|max:100',
            'settings.require_quiz_pass' => 'nullable|boolean',
            'educational_path_ids' => 'nullable|array',
            'educational_path_ids.*' => 'exists:educational_paths,id',
        ]);

        DB::beginTransaction();
        try {
            // Generate slug if not provided
            $user = $request->user();
            if (RoleHelper::isTeacher($user)) {
                $validated['instructor_id'] = $user->id;
            } elseif (empty($validated['instructor_id'])) {
                DB::rollBack();
                return $this->validationErrorResponse(['instructor_id' => ['The instructor id field is required.']]);
            }

            if (($validated['status'] ?? 'draft') === 'published' && RoleHelper::isTeacher($user) && ! $user->isApprovedTeacher()) {
                return $this->errorResponse('Teacher account is pending approval', 403);
            }

            if ($error = $this->assertLevelMatchesStage((int) $validated['level_id'], (int) $validated['educational_stage_id'])) {
                DB::rollBack();

                return $error;
            }
            if (($validated['pricing_type'] ?? 'free') === 'paid' && (float) $validated['price'] <= 0) {
                DB::rollBack();

                return $this->errorResponse('Paid courses require a price greater than zero.', 422);
            }
            $validated['checkout_methods'] = $validated['checkout_methods'] ?? 'manual';

            $slugSource = $validated['slug'] ?? ($validated['title_ar'] ?? $validated['title']);
            $validated['slug'] = Slug::unique(
                $validated['slug'] ?? $slugSource,
                fn ($slug) => Course::where('slug', $slug)->exists(),
                'course'
            );
            
            // Set default status if not provided
            if (!isset($validated['status'])) {
                $validated['status'] = 'draft';
            }
            
            $validated['published_at'] = $validated['status'] === 'published' ? now() : null;

            $course = Course::create($validated);

            // Attach educational paths if provided
            if (isset($validated['educational_path_ids']) && is_array($validated['educational_path_ids']) && count($validated['educational_path_ids']) > 0) {
                $pathData = [];
                foreach ($validated['educational_path_ids'] as $index => $pathId) {
                    $pathData[$pathId] = [
                        'is_required' => false,
                        'sort_order' => $index,
                        'created_at' => now(),
                        'updated_at' => now()
                    ];
                }
                $course->educationalPaths()->attach($pathData);
            }

            $course->load([
                'instructor:id,name,email',
                'educationalStage:id,name,name_ar,name_en',
                'schoolType:id,name,name_ar,name_en',
                'level:id,name,name_ar,name_en,level_number',
                'subject:id,name,name_ar,name_en',
                'educationalPaths:id,name,name_ar,name_en,educational_stage_id'
            ]);

            DB::commit();
            return $this->successResponse($course, 'Course created successfully', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create course: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified course.
     */
    public function show(Request $request, Course $course)
    {
        if (! $this->canViewCourse($request, $course)) {
            return $this->errorResponse('Course not found', 404);
        }

        $this->loadCourseDetail($request, $course);

        return $this->courseDetailResponse($request, $course);
    }

    /**
     * Display the specified course by slug.
     */
    public function showBySlug(Request $request, $slug)
    {
        $course = Course::where('slug', $slug)->first();
        
        if (!$course || ! $this->canViewCourse($request, $course)) {
            return $this->errorResponse('Course not found', 404);
        }

        $this->loadCourseDetail($request, $course, true);

        return $this->courseDetailResponse($request, $course);
    }

    /**
     * Get related courses.
     */
    public function related(Request $request)
    {
        $user = $request->user('sanctum');
        $courseId = $request->get('course_id');
        $limit = $request->get('limit', 5);
        $include = $request->get('include', '');

        if (!$courseId) {
            return $this->errorResponse('Course ID is required', 400);
        }

        // Get the current course to find related courses
        $currentCourse = Course::find($courseId);
        if (!$currentCourse) {
            return $this->errorResponse('Course not found', 404);
        }

        if (! $this->canViewCourse($request, $currentCourse)) {
            return $this->errorResponse('Course not found', 404);
        }

        $query = Course::where('id', '!=', $courseId)->published();

        $query->where('level_id', $currentCourse->level_id)
            ->where('educational_stage_id', $currentCourse->educational_stage_id);

        app(StudentCatalogService::class)->applyStudentScope($query, $user);

        // Include relationships if requested
        if ($include) {
            $includes = explode(',', $include);
            $allowedIncludes = ['instructor', 'subject', 'level', 'educationalStage', 'schoolType', 'currency', 'language'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $query->with($validIncludes);
            }
        }

        $relatedCourses = $query->limit($limit)->get();

        return $this->successResponse($relatedCourses, 'Related courses retrieved successfully');
    }

    /**
     * Update the specified course.
     */
    public function update(Request $request, Course $course)
    {
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('courses')->ignore($course->id)],
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'cover_image' => 'nullable|string',
            'instructor_id' => 'sometimes|required|exists:users,id',
            'educational_stage_id' => ['sometimes', 'required', 'exists:educational_stages,id', new EducationalStageBelongsToSchoolType($request->school_type_id ?: $course->school_type_id)],
            'school_type_id' => 'sometimes|required|exists:school_types,id',
            'level_id' => 'sometimes|required|exists:levels,id',
            'subject_id' => 'sometimes|required|exists:subjects,id',
            'language_code' => 'sometimes|required|exists:site_languages,code',
            'price' => 'sometimes|required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'pricing_type' => 'sometimes|required|in:free,paid',
            'checkout_methods' => 'nullable|in:manual,fawry,both',
            'status' => 'sometimes|required|in:draft,published,archived',
            'duration_hours' => 'nullable|integer|min:0',
            'is_featured' => 'boolean',
            'is_certificate_available' => 'boolean',
            'certificate_template' => 'nullable|string',
            'tags' => 'nullable|array',
            'prerequisites' => 'nullable|array',
            'learning_objectives' => 'nullable|array',
            'target_audience' => 'nullable|array',
            'faqs' => 'nullable|array',
            'faqs.*.question' => 'nullable|string',
            'faqs.*.answer' => 'nullable|string',
            'seo' => 'nullable|array',
            'seo.meta_title' => 'nullable|string|max:255',
            'seo.meta_description' => 'nullable|string|max:500',
            'seo.meta_keywords' => 'nullable|string|max:500',
            'seo.og_title' => 'nullable|string|max:255',
            'seo.og_description' => 'nullable|string|max:500',
            'seo.og_image' => 'nullable|string|max:500',
            'settings' => 'nullable|array',
            'settings.max_students' => 'nullable|integer|min:0',
            'settings.auto_enroll' => 'nullable|boolean',
            'settings.require_approval' => 'nullable|boolean',
            'settings.access_duration' => 'nullable|integer|min:0',
            'settings.access_duration_unit' => 'nullable|in:days,months,years',
            'settings.drip_content' => 'nullable|boolean',
            'settings.completion_percentage' => 'nullable|integer|min:0|max:100',
            'settings.require_quiz_pass' => 'nullable|boolean',
            'educational_path_ids' => 'nullable|array',
            'educational_path_ids.*' => 'exists:educational_paths,id',
        ]);

        DB::beginTransaction();
        try {
            // Handle slug update
            $user = $request->user();
            if (! app(LessonAccessService::class)->canManageCourse($user, $course)) {
                DB::rollBack();
                return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
            }

            if (RoleHelper::isTeacher($user)) {
                unset($validated['instructor_id']);
                if (($validated['status'] ?? null) === 'published' && ! $user->isApprovedTeacher()) {
                    DB::rollBack();
                    return $this->errorResponse('Teacher account is pending approval', 403);
                }
            }

            $nextStage = $validated['educational_stage_id'] ?? $course->educational_stage_id;
            $nextLevel = $validated['level_id'] ?? $course->level_id;
            if ($error = $this->assertLevelMatchesStage((int) $nextLevel, (int) $nextStage)) {
                DB::rollBack();

                return $error;
            }
            if ($this->courseHasCurrentYearLocks($course)
                && ((isset($validated['educational_stage_id']) && (int) $validated['educational_stage_id'] !== (int) $course->educational_stage_id)
                    || (isset($validated['level_id']) && (int) $validated['level_id'] !== (int) $course->level_id))) {
                DB::rollBack();

                return $this->errorResponse('Stage and level cannot change after current-year enrollments or open invoices.', 422);
            }
            $priceChanged = isset($validated['price']) || array_key_exists('sale_price', $validated) || isset($validated['checkout_methods']);
            $pricingType = $validated['pricing_type'] ?? $course->pricing_type;
            $price = $validated['price'] ?? $course->price;
            if ($pricingType === 'paid' && (float) $price <= 0) {
                DB::rollBack();

                return $this->errorResponse('Paid courses require a price greater than zero.', 422);
            }

            if (isset($validated['slug'])) {
                $validated['slug'] = Slug::unique(
                    $validated['slug'],
                    fn ($slug) => Course::where('slug', $slug)->where('id', '!=', $course->id)->exists(),
                    'course'
                );
            } elseif (isset($validated['title']) && $validated['title'] !== $course->title && !$request->has('slug')) {
                $validated['slug'] = Slug::unique(
                    $validated['title_ar'] ?? $validated['title'],
                    fn ($slug) => Course::where('slug', $slug)->where('id', '!=', $course->id)->exists(),
                    'course'
                );
            }

            // Update published_at if status changed to published
            if (isset($validated['status']) && $validated['status'] === 'published' && !$course->published_at) {
                $validated['published_at'] = now();
            }

            $course->update($validated);
            $course->updateStats();
            if ($priceChanged) {
                CancelUnpaidCoursePaymentsJob::dispatch($course->id)->afterCommit();
            }

            // Update educational paths if provided
            if (isset($validated['educational_path_ids'])) {
                if (is_array($validated['educational_path_ids']) && count($validated['educational_path_ids']) > 0) {
                    $pathData = [];
                    foreach ($validated['educational_path_ids'] as $index => $pathId) {
                        $pathData[$pathId] = [
                            'is_required' => false,
                            'sort_order' => $index,
                            'updated_at' => now()
                        ];
                    }
                    $course->educationalPaths()->sync($pathData);
                } else {
                    // If empty array provided, detach all paths
                    $course->educationalPaths()->detach();
                }
            }
            
            $course->load([
                'instructor:id,name,email',
                'educationalStage:id,name,name_ar,name_en',
                'schoolType:id,name,name_ar,name_en',
                'level:id,name,name_ar,name_en,level_number',
                'subject:id,name,name_ar,name_en',
                'educationalPaths:id,name,name_ar,name_en,educational_stage_id'
            ]);

            DB::commit();
            return $this->successResponse($course, 'Course updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update course: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified course.
     */
    public function destroy(Request $request, Course $course)
    {
        if (! app(LessonAccessService::class)->canManageCourse($request->user(), $course)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        DB::beginTransaction();
        try {
            $course->delete();
            DB::commit();
            return $this->successResponse(null, 'Course deleted successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to delete course: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get courses by instructor.
     */
    public function byInstructor(Request $request, $instructorId)
    {
        $user = $request->user('sanctum');
        $queryPublishedOnly = ! RoleHelper::isAdmin($user) && (! RoleHelper::isTeacher($user) || (int) $user->id !== (int) $instructorId);

        $query = Course::with([
            'educationalStage:id,name,name_ar,name_en',
            'schoolType:id,name,name_ar,name_en',
            'level:id,name,name_ar,name_en,level_number',
            'subject:id,name,name_ar,name_en'
        ]);
        $query->where('instructor_id', $instructorId)
            ->when($queryPublishedOnly, fn ($inner) => $inner->published())
            ->orderBy('created_at', 'desc');
        if ($queryPublishedOnly) {
            app(StudentCatalogService::class)->applyStudentScope($query, $user);
        }
        $courses = $query->get();

        return $this->successResponse($courses, 'Instructor courses retrieved successfully');
    }

    /**
     * Get featured courses.
     */
    public function featured(Request $request)
    {
        $user = $request->user('sanctum');
        $query = Course::with([
            'instructor:id,name,profile_image',
            'educationalStage:id,name,name_ar,name_en',
            'schoolType:id,name,name_ar,name_en',
            'level:id,name,name_ar,name_en,level_number',
            'subject:id,name,name_ar,name_en'
        ]);
        $query->featured()
            ->published()
            ->orderBy('sort_order')
            ->limit(10);
        app(StudentCatalogService::class)->applyStudentScope($query, $user);
        $courses = $query->get();

        // Exclude description fields for featured courses display
        $courses->transform(function ($course) {
            unset($course->description);
            unset($course->html_description);
            return $course;
        });

        return $this->successResponse($courses, 'Featured courses retrieved successfully');
    }

    /**
     * Get course statistics.
     */
    public function stats(Request $request, Course $course)
    {
        if (! app(LessonAccessService::class)->canManageCourse($request->user(), $course)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        $stats = [
            'total_students' => $course->enrollments()->count(),
            'active_students' => $course->enrollments()->where('status', 'active')->count(),
            'completed_students' => $course->enrollments()->where('status', 'completed')->count(),
            'total_lessons' => $course->lessons()->count(),
            'published_lessons' => $course->lessons()->where('status', 'published')->count(),
            'total_quizzes' => $course->quizzes()->count(),
            'total_purchases' => $course->purchases()->where('payment_status', 'completed')->count(),
            'total_revenue' => $course->purchases()->where('payment_status', 'completed')->sum('final_amount'),
            'average_rating' => $course->rating,
            'reviews_count' => $course->reviews_count,
        ];

        return $this->successResponse($stats, 'Course statistics retrieved successfully');
    }

    /**
     * Enroll user in course.
     */
    public function enroll(Request $request, Course $course)
    {
        $userId = $request->user()->id;

        if ($course->status !== 'published') {
            return $this->errorResponse('Course is not available for enrollment', 422);
        }

        // Check if already enrolled
        if ($course->isEnrolledBy($userId)) {
            return $this->errorResponse('User is already enrolled in this course', 400);
        }

        if ($course->pricing_type !== 'free') {
            return $this->errorResponse('This course requires payment approval before enrollment', 403);
        }

        $user = $request->user();
        if (! $this->canViewCourse($request, $course)) {
            return $this->errorResponse('Course not found', 404);
        }
        if (app(AcademicYearService::class)->current() === null) {
            return $this->errorResponse('Current academic year is not configured.', 422);
        }
        if (RoleHelper::isStudent($user) && ! app(StudentCatalogService::class)->studentMatchesCourse($user, $course)) {
            return $this->errorResponse('Course not found', 404);
        }

        try {
            $enrollment = app(EnrollmentService::class)->grantCurrentYear($user, $course);

            return $this->successResponse($enrollment, 'User enrolled successfully', 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to enroll user: '.$e->getMessage(), 500);
        }
    }

    /**
     * Get enrolled users for a course.
     */
    public function enrolledUsers(Request $request, Course $course)
    {
        if (! app(LessonAccessService::class)->canManageCourse($request->user(), $course)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        $enrollments = $course->enrollments()
            ->with(['user:id,name,email,profile_image'])
            ->orderBy('enrolled_at', 'desc')
            ->paginate(15);

        return $this->successResponse($enrollments, 'Enrolled users retrieved successfully');
    }

    /**
     * Force enroll user in course (Admin only).
     */
    public function forceEnroll(Request $request, Course $course)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'status' => 'nullable|in:active,completed,suspended,cancelled',
        ]);

        $userId = $validated['user_id'];
        $student = \App\Models\User::findOrFail($userId);

        if ($course->isEnrolledBy($userId)) {
            return $this->errorResponse('User is already enrolled in this course', 400);
        }

        try {
            $enrollment = app(EnrollmentService::class)->grantCurrentYear(
                $student,
                $course,
                $validated['status'] ?? 'active'
            );

            return $this->successResponse($enrollment, 'User force enrolled successfully', 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to force enroll user: '.$e->getMessage(), 500);
        }
    }

    /**
     * Force publish course (Admin only).
     */
    public function forcePublish(Course $course)
    {
        DB::beginTransaction();
        try {
            $course->update([
                'status' => 'published',
                'published_at' => now(),
            ]);

            DB::commit();
            return $this->successResponse($course, 'Course force published successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to force publish course: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Force feature course (Admin only).
     */
    public function forceFeature(Request $request, Course $course)
    {
        $validated = $request->validate([
            'is_featured' => 'required|boolean',
        ]);

        DB::beginTransaction();
        try {
            $course->update([
                'is_featured' => $validated['is_featured'],
            ]);

            DB::commit();
            return $this->successResponse($course, 'Course featured status updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update featured status: ' . $e->getMessage(), 500);
        }
    }

    private function canViewCourse(Request $request, Course $course): bool
    {
        $user = $request->user('sanctum') ?? $request->user();
        $access = app(LessonAccessService::class);
        if ($access->canManageCourse($user, $course)) {
            return true;
        }

        if ($course->status !== 'published' || ! $course->published_at || $course->published_at->isFuture()) {
            return false;
        }

        if (RoleHelper::isStudent($user)) {
            return $access->studentCourseVisible($user, $course);
        }

        return true;
    }

    private function loadCourseDetail(Request $request, Course $course, bool $withLanguage = false): void
    {
        $user = $request->user('sanctum') ?? $request->user();
        $manager = app(LessonAccessService::class)->canManageCourse($user, $course);
        $instructorFields = $manager ? 'instructor:id,name,email,profile_image' : 'instructor:id,name,profile_image';

        $relations = [
            $instructorFields,
            'educationalStage:id,name,name_ar,name_en',
            'schoolType:id,name,name_ar,name_en',
            'level:id,name,name_ar,name_en,level_number',
            'subject:id,name,name_ar,name_en',
            'lessons' => fn ($query) => $query->orderBy('order_index'),
            'quizzes',
        ];
        if ($withLanguage) {
            $relations[] = 'language:code,name,native_name,is_rtl';
        }

        $course->load($relations);
        $year = app(AcademicYearService::class)->current();
        $course->loadCount(['enrollments as enrollments_count' => function ($query) use ($year) {
            $query->whereIn('status', ['active', 'completed'])
                ->when($year, fn ($inner) => $inner->where('academic_year', $year));
        }]);
        $course->setAttribute('enrollments', $course->enrollments_count);
    }

    private function courseDetailResponse(Request $request, Course $course)
    {
        $user = $request->user('sanctum') ?? $request->user();
        $manager = app(LessonAccessService::class)->canManageCourse($user, $course);
        CourseOutline::applyToCourse($course, ! $manager);

        $response = $this->successResponse($course, 'Course retrieved successfully');
        if (RoleHelper::isStudent($user)) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }

    private function assertLevelMatchesStage(?int $levelId, ?int $stageId): ?\Illuminate\Http\JsonResponse
    {
        if (! $levelId || ! $stageId) {
            return null;
        }
        $level = Level::find($levelId);
        if (! $level || (int) $level->educational_stage_id !== (int) $stageId) {
            return $this->errorResponse('Level must belong to the selected educational stage.', 422);
        }

        return null;
    }

    private function courseHasCurrentYearLocks(Course $course): bool
    {
        $year = app(AcademicYearService::class)->current();
        if (! $year) {
            return false;
        }

        $hasEnrollments = $course->enrollments()
            ->where('academic_year', $year)
            ->whereIn('status', ['active', 'completed'])
            ->exists();
        $hasInvoices = Payment::query()->where('course_id', $course->id)->where('academic_year', $year)->where('status', 'pending')->exists()
            || PaymentRequest::query()->where('course_id', $course->id)->where('academic_year', $year)->where('status', 'pending')->exists();

        return $hasEnrollments || $hasInvoices;
    }
}
