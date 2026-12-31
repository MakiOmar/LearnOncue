<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Traits\ApiResponse;
use App\Jobs\CancelUnpaidCoursePaymentsJob;
use App\Models\Level;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Rules\EducationalStageBelongsToSchoolType;
use App\Services\AcademicYearService;
use App\Services\EnrollmentService;
use App\Services\LessonAccessService;
use App\Services\StudentCatalogService;
use App\Support\Pagination;
use App\Support\RoleHelper;
use App\Support\Slug;
use App\Support\TranslationApiHelper;
use App\Services\EntityTranslationPresenter;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CourseController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the courses.
     */
    public function index(Request $request)
    {
        $user = $request->user('sanctum');
        $catalog = app(StudentCatalogService::class);
        if (RoleHelper::isStudent($user) && app(AcademicYearService::class)->current() === null) {
            return $this->errorResponse(api_message('current_academic_year_is_not_configured'), 422);
        }
        $forPublic = ! RoleHelper::isAdmin($user) && ! (RoleHelper::isTeacher($user) && $request->boolean('mine'));
        $instructorColumns = $forPublic ? 'instructor:id,name,profile_image' : 'instructor:id,name,email,profile_image';

        $query = Course::with([
            $instructorColumns,
            'educationalStage:id,name',
            'schoolType:id,name',
            'level:id,name,level_number',
            'subject:id,name',
            'language:code,name,native_name,is_rtl',
            'currency:id,code,symbol',
        ])->withSum(['lessons as lessons_duration_minutes' => function ($lessonQuery) use ($forPublic) {
            if ($forPublic) {
                $lessonQuery->published();
            }
        }], 'duration_minutes');

        if (! RoleHelper::isAdmin($user)) {
            if (RoleHelper::isTeacher($user) && $request->boolean('mine')) {
                $query->where('instructor_id', $user->id);
            } elseif ($request->boolean('enrolled')) {
                $query->published();
            } else {
                $query->publiclyListed();
            }
        }

        \App\Support\LocaleListing::constrainCourses($query);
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
            \App\Support\LocaleListing::searchAnyTranslation($query, ['title', 'description'], (string) $search);
        }

        if ($request->boolean('enrolled')) {
            $user = $request->user('sanctum') ?? $request->user();
            if (!$user) {
                return $this->errorResponse(api_message('authentication_required_to_view_enrolled_courses'), 401);
            }
            $year = app(AcademicYearService::class)->current();
            $query->whereHas('enrollments', function ($q) use ($user, $year) {
                $q->where('user_id', $user->id)
                    ->whereIn('status', ['active', 'completed'])
                    ->when($year, fn ($inner) => $inner->where('academic_year', $year));
            });
        }

        $sortBy = $request->get('sort_by', 'created_at');
        if ($sortBy === 'title') {
            \App\Support\LocaleListing::orderByTranslation($query, 'course_translations', 'course_id', 'title', (string) $request->get('sort_order', 'desc'));
        } else {
            Pagination::sort($query, $request, ['price', 'rating', 'students_count', 'status', 'created_at']);
        }

        $courses = $query->paginate(Pagination::perPage($request));

        TranslationApiHelper::eagerLoadCourseTranslations($courses);
        $courses->setCollection(
            TranslationApiHelper::presentCourses($courses->getCollection(), $request, $forPublic)
        );
        TranslationApiHelper::presentNestedLoaded($courses, $request, $forPublic);

        if ($request->boolean('enrolled') && $user) {
            $this->attachEnrollmentProgress($courses->getCollection(), $user);
        }

        // For public listings, exclude description fields to reduce payload
        if ($request->get('exclude_description', false)) {
            $courses->getCollection()->transform(function ($course) {
                $course->makeHidden(['description', 'html_description']);
                if (is_array($course->translation ?? null)) {
                    $translation = $course->translation;
                    unset($translation['description']);
                    $course->setAttribute('translation', $translation);
                }

                return $course;
            });
        }

        $response = $this->successResponse($courses, api_message('courses_retrieved_successfully'));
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
    public function store(\App\Http\Requests\StoreCourseRequest $request)
    {
        $validated = $request->validated();

        if (array_key_exists('duration_hours', $validated) && $validated['duration_hours'] === null) {
            $validated['duration_hours'] = 0;
        }

        $translations = NestedTranslations::pull($validated);

        DB::beginTransaction();
        try {
            // Generate slug if not provided
            $user = $request->user();
            if (RoleHelper::isTeacher($user)) {
                $validated['instructor_id'] = $user->id;
            } elseif (empty($validated['instructor_id'])) {
                DB::rollBack();
                return $this->validationErrorResponse(['instructor_id' => [api_message('instructor_id_required')]]);
            }

            if (($validated['status'] ?? 'draft') === 'published' && RoleHelper::isTeacher($user) && ! $user->isApprovedTeacher()) {
                DB::rollBack();

                return $this->errorResponse(api_message('teacher_account_is_pending_approval'), 403);
            }

            if ($error = $this->assertLevelMatchesStage((int) ($validated['level_id'] ?? 0), (int) ($validated['educational_stage_id'] ?? 0))) {
                DB::rollBack();

                return $error;
            }
            if (($validated['pricing_type'] ?? 'free') === 'paid' && (float) $validated['price'] <= 0) {
                DB::rollBack();

                return $this->errorResponse(api_message('paid_courses_require_a_price_greater_than_zero'), 422);
            }
            $validated['checkout_methods'] = $validated['checkout_methods'] ?? 'manual';

            $slugSource = $validated['slug'] ?? \App\Support\NestedTranslations::defaultText($translations, 'title');
            $validated['title'] = \App\Support\NestedTranslations::defaultText($translations, 'title');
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
            app(TranslationWriteService::class)->syncCourse($course, $translations);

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
                'educationalStage:id,name',
                'schoolType:id,name',
                'level:id,name,level_number',
                'subject:id,name',
                'educationalPaths:id,name,educational_stage_id'
            ]);

            DB::commit();
            return $this->successResponse($course, api_message('course_created_successfully'), 201);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_create_course'), 500);
        }
    }

    /**
     * Display the specified course.
     */
    public function show(Request $request, Course $course)
    {
        if (! $this->canViewCourse($request, $course)) {
            return $this->errorResponse(api_message('course_not_found'), 404);
        }

        $this->loadAndPresentCourse($request, $course);
        if ($missing = $this->missingLocaleResponse($request, $course)) {
            return $missing;
        }

        return $this->courseDetailResponse($request, $course);
    }

    /**
     * Display the specified course by slug.
     */
    public function showBySlug(Request $request, $slug)
    {
        $course = Course::where('slug', $slug)->first();
        
        if (!$course || ! $this->canViewCourse($request, $course)) {
            return $this->errorResponse(api_message('course_not_found'), 404);
        }

        $this->loadAndPresentCourse($request, $course);
        if ($missing = $this->missingLocaleResponse($request, $course)) {
            return $missing;
        }

        return $this->courseDetailResponse($request, $course);
    }

    private function missingLocaleResponse(Request $request, Course $course)
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (TranslationApiHelper::canManageCourse($request, $course)) {
            return null;
        }
        if ($user && $course->isEnrolledBy($user->id)) {
            return null;
        }
        if (\App\Support\LocaleListing::courseHasLocale($course)) {
            return null;
        }

        return $this->errorResponse(api_message('course_not_found'), 404);
    }

    private function loadAndPresentCourse(Request $request, Course $course): void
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
        $year = app(AcademicYearService::class)->current();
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
        $presenter = app(EntityTranslationPresenter::class);
        $locales = $presenter->localesToEagerLoadForLearning(collect([$course]));
        if ($locales !== []) {
            $course->load(['translations' => fn ($query) => $query->whereIn('locale', $locales)]);
            if ($course->relationLoaded('lessons')) {
                $course->lessons->load(['translations' => fn ($query) => $query->whereIn('locale', $locales)]);
            }
        }

        $presenter->attachCourseTranslation($course, $adminExact, $forPublic);
        if ($course->relationLoaded('lessons')) {
            $course->setRelation('lessons', $course->lessons->map(function ($lesson) use ($presenter, $course, $adminExact, $forPublic) {
                $presented = $presenter->attachLessonTranslation($lesson, $course->language_code, $adminExact, $forPublic);

                return $adminExact ? $presented : $presented->hideBodyFields();
            }));
        }

        TranslationApiHelper::presentCourseNestedRelations($course, $request, $adminExact, $forPublic);

        $viewer = $request->user('sanctum') ?? $request->user();
        $fullAccess = app(LessonAccessService::class)->hasFullAccess($viewer, $course);
        $course->setAttribute('has_access', $fullAccess);
        $course->lessons->each(fn ($lesson) => $lesson->setAttribute('can_access', $fullAccess || (bool) $lesson->is_preview));
        if ($viewer && $course->relationLoaded('lessons')) {
            $progressByLesson = \App\Models\LessonProgress::query()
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
            $year = app(AcademicYearService::class)->current();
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

    private function attachEnrollmentProgress($courses, $user): void
    {
        $courseIds = $courses->pluck('id')->filter()->values();
        if ($courseIds->isEmpty()) {
            return;
        }

        $year = app(AcademicYearService::class)->current();
        $enrollments = \App\Models\CourseEnrollment::query()
            ->where('user_id', $user->id)
            ->whereIn('course_id', $courseIds)
            ->when($year, fn ($query) => $query->where('academic_year', $year))
            ->get()
            ->keyBy('course_id');
        $startedCourseIds = \App\Models\LessonProgress::query()
            ->where('user_id', $user->id)
            ->whereHas('lesson', fn ($query) => $query->whereIn('course_id', $courseIds))
            ->with('lesson:id,course_id')
            ->get()
            ->pluck('lesson.course_id')
            ->unique();
        $paidCourseIds = \App\Models\CoursePurchase::query()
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

    /**
     * Get related courses.
     */
    public function related(Request $request)
    {
        $courseId = $request->get('course_id');
        $include = $request->get('include', '');

        if (!$courseId) {
            return $this->errorResponse(api_message('course_id_is_required'), 400);
        }

        // Get the current course to find related courses
        $limit = max(1, min(20, (int) $request->get('limit', 5)));
        $currentCourse = Course::find($courseId);
        if (!$currentCourse || ! $this->canViewCourse($request, $currentCourse)) {
            return $this->errorResponse(api_message('course_not_found'), 404);
        }

        $query = Course::where('id', '!=', $courseId)->publiclyListed();
        \App\Support\LocaleListing::constrainCourses($query);
        app(StudentCatalogService::class)->applyStudentScope($query, $request->user('sanctum'));

        $query->where('level_id', $currentCourse->level_id)
            ->where('educational_stage_id', $currentCourse->educational_stage_id);

        // Include relationships if requested
        if ($include) {
            $includes = explode(',', $include);
            $allowedIncludes = ['instructor', 'subject', 'level', 'educationalStage', 'schoolType', 'currency', 'language'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $query->with(array_map(function ($include) {
                    return $include === 'instructor' ? 'instructor:id,name,profile_image' : $include;
                }, $validIncludes));
            }
        }

        $relatedCourses = $query->limit($limit)->get();
        TranslationApiHelper::eagerLoadCourseTranslations($relatedCourses);
        $relatedCourses = TranslationApiHelper::presentCourses($relatedCourses, $request, true);
        TranslationApiHelper::presentNestedLoaded($relatedCourses, $request, true);

        return $this->successResponse($relatedCourses, api_message('related_courses_retrieved_successfully'));
    }

    /**
     * Update the specified course.
     */
    public function update(\App\Http\Requests\UpdateCourseRequest $request, Course $course)
    {
        $validated = $request->validated();

        if (array_key_exists('duration_hours', $validated) && $validated['duration_hours'] === null) {
            $validated['duration_hours'] = 0;
        }

        $translations = NestedTranslations::pull($validated);

        DB::beginTransaction();
        try {
            // Handle slug update
            $user = $request->user();
            if (! app(LessonAccessService::class)->canManageCourse($user, $course)) {
                DB::rollBack();
                return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
            }

            if (RoleHelper::isTeacher($user)) {
                unset($validated['instructor_id']);
                if (($validated['status'] ?? null) === 'published' && ! $user->isApprovedTeacher()) {
                    DB::rollBack();
                    return $this->errorResponse(api_message('teacher_account_is_pending_approval'), 403);
                }
            }

            $levelId = (int) ($validated['level_id'] ?? $course->level_id);
            $stageId = (int) ($validated['educational_stage_id'] ?? $course->educational_stage_id);
            if ($error = $this->assertLevelMatchesStage($levelId, $stageId)) {
                DB::rollBack();

                return $error;
            }
            if ($this->courseHasCurrentYearLocks($course) && (
                ($validated['level_id'] ?? $course->level_id) != $course->level_id
                || ($validated['educational_stage_id'] ?? $course->educational_stage_id) != $course->educational_stage_id
            )) {
                DB::rollBack();

                return $this->errorResponse(api_message('stage_and_level_cannot_change_while_current_year_enrollments_or_unpaid_invoices_exist'), 422);
            }
            $pricingType = $validated['pricing_type'] ?? $course->pricing_type;
            $price = $validated['price'] ?? $course->price;
            if ($pricingType === 'paid' && (float) $price <= 0) {
                DB::rollBack();

                return $this->errorResponse(api_message('paid_courses_require_a_price_greater_than_zero'), 422);
            }
            $priceChanged = array_key_exists('price', $validated) && (float) $validated['price'] !== (float) $course->price
                || array_key_exists('sale_price', $validated) && (float) ($validated['sale_price'] ?? 0) !== (float) ($course->sale_price ?? 0);

            if (isset($validated['slug'])) {
                $validated['slug'] = Slug::unique(
                    $validated['slug'],
                    fn ($slug) => Course::where('slug', $slug)->where('id', '!=', $course->id)->exists(),
                    'course'
                );
            } elseif (isset($validated['title']) && $validated['title'] !== $course->title && !$request->has('slug')) {
                $validated['slug'] = Slug::unique(
                    \App\Support\NestedTranslations::defaultText($translations, 'title') ?: $course->title,
                    fn ($slug) => Course::where('slug', $slug)->where('id', '!=', $course->id)->exists(),
                    'course'
                );
            }

            // Update published_at if status changed to published
            if (isset($validated['status']) && $validated['status'] === 'published' && !$course->published_at) {
                $validated['published_at'] = now();
            }

            $course->update($validated);
            app(TranslationWriteService::class)->syncCourse($course, $translations);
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
                'educationalStage:id,name',
                'schoolType:id,name',
                'level:id,name,level_number',
                'subject:id,name',
                'educationalPaths:id,name,educational_stage_id'
            ]);

            DB::commit();
            return $this->successResponse($course, api_message('course_updated_successfully'));
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_update_course'), 500);
        }
    }

    /**
     * Remove the specified course.
     */
    public function destroy(Request $request, Course $course)
    {
        if ($request->user()->cannot('delete', $course)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        DB::beginTransaction();
        try {
            $course->delete();
            DB::commit();
            return $this->successResponse(null, api_message('course_deleted_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_delete_course'), 500);
        }
    }

    public function bulkOperations(Request $request, LessonAccessService $access)
    {
        $validated = $request->validate([
            'action' => 'required|in:publish,unpublish,archive,feature,unfeature,delete',
            'course_ids' => 'required|array|min:1|max:100',
            'course_ids.*' => 'integer|distinct|exists:courses,id',
        ]);

        $user = $request->user();
        $action = $validated['action'];
        $courses = Course::whereIn('id', $validated['course_ids'])->get();

        if ($courses->contains(fn (Course $course) => ! $access->canManageCourse($user, $course))) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }
        if (in_array($action, ['feature', 'unfeature'], true) && ! RoleHelper::isAdmin($user)) {
            return $this->errorResponse(api_message('only_admins_can_feature_courses'), 403);
        }
        if ($action === 'publish' && RoleHelper::isTeacher($user) && ! $user->isApprovedTeacher()) {
            return $this->errorResponse(api_message('teacher_account_is_pending_approval'), 403);
        }

        DB::transaction(function () use ($courses, $action) {
            foreach ($courses as $course) {
                match ($action) {
                    'publish' => $course->update(['status' => 'published', 'published_at' => $course->published_at ?? now()]),
                    'unpublish' => $course->update(['status' => 'draft']),
                    'archive' => $course->update(['status' => 'archived']),
                    'feature' => $course->update(['is_featured' => true]),
                    'unfeature' => $course->update(['is_featured' => false]),
                    'delete' => $course->delete(),
                };
            }
        });

        return $this->successResponse(['action' => $action, 'affected_count' => $courses->count()], api_message('bulk_operation_completed'));
    }

    /**
     * Get courses by instructor.
     */
    public function byInstructor(Request $request, $instructorId)
    {
        $user = $request->user('sanctum');
        $queryPublishedOnly = ! RoleHelper::isAdmin($user) && (! RoleHelper::isTeacher($user) || (int) $user->id !== (int) $instructorId);

        $coursesQuery = Course::with([
            'educationalStage:id,name',
            'schoolType:id,name',
            'level:id,name,level_number',
            'subject:id,name'
        ])
        ->where('instructor_id', $instructorId)
        ->when($queryPublishedOnly, fn ($query) => $query->published());
        \App\Support\LocaleListing::constrainCourses($coursesQuery);
        if ($queryPublishedOnly) {
            app(StudentCatalogService::class)->applyStudentScope($coursesQuery, $user);
        }
        $courses = $coursesQuery->orderBy('created_at', 'desc')->paginate(Pagination::perPage($request));
        $forPublic = ! RoleHelper::isAdmin($user) && ! (RoleHelper::isTeacher($user) && (int) $user->id === (int) $instructorId);
        TranslationApiHelper::eagerLoadCourseTranslations($courses);
        $courses->setCollection(
            TranslationApiHelper::presentCourses($courses->getCollection(), $request, $forPublic)
        );
        TranslationApiHelper::presentNestedLoaded($courses, $request, $forPublic);

        return $this->successResponse($courses, api_message('instructor_courses_retrieved_successfully'));
    }

    /**
     * Get featured courses.
     */
    public function featured(Request $request)
    {
        $query = Course::with([
            'instructor:id,name,profile_image',
            'educationalStage:id,name',
            'schoolType:id,name',
            'level:id,name,level_number',
            'subject:id,name'
        ])
        ->featured()
        ->publiclyListed()
        ->tap(fn ($inner) => \App\Support\LocaleListing::constrainCourses($inner))
        ->orderBy('sort_order')
        ->limit(10);
        app(StudentCatalogService::class)->applyStudentScope($query, $request->user('sanctum'));
        $courses = $query->get();

        TranslationApiHelper::eagerLoadCourseTranslations($courses);
        $courses = TranslationApiHelper::presentCourses($courses, $request, true);
        TranslationApiHelper::presentNestedLoaded($courses, $request, true);

        // Exclude description fields for featured courses display
        $courses->transform(function ($course) {
            unset($course->description);
            unset($course->html_description);
            return $course;
        });

        return $this->successResponse($courses, api_message('featured_courses_retrieved_successfully'));
    }

    /**
     * Get course statistics.
     */
    public function stats(Request $request, Course $course)
    {
        if (! app(LessonAccessService::class)->canManageCourse($request->user(), $course)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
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

        return $this->successResponse($stats, api_message('course_statistics_retrieved_successfully'));
    }

    /**
     * Enroll user in course.
     */
    public function enroll(Request $request, Course $course)
    {
        $user = $request->user();
        $userId = $user->id;

        if ($course->status !== 'published') {
            return $this->errorResponse(api_message('course_is_not_available_for_enrollment'), 422);
        }

        if ($course->isEnrolledBy($userId)) {
            return $this->errorResponse(api_message('user_is_already_enrolled_in_this_course'), 400);
        }

        if ($course->pricing_type !== 'free') {
            return $this->errorResponse(api_message('this_course_requires_payment_approval_before_enrollment'), 403);
        }

        if (! $this->canViewCourse($request, $course)) {
            return $this->errorResponse(api_message('course_not_found'), 404);
        }
        if (app(AcademicYearService::class)->current() === null) {
            return $this->errorResponse(api_message('current_academic_year_is_not_configured'), 422);
        }
        if (RoleHelper::isStudent($user) && ! app(StudentCatalogService::class)->studentMatchesCourse($user, $course)) {
            return $this->errorResponse(api_message('course_not_found'), 404);
        }

        try {
            $enrollment = app(EnrollmentService::class)->grantCurrentYear($user, $course);

            return $this->successResponse($enrollment, api_message('user_enrolled_successfully'), 201);
        } catch (\Exception $e) {
            report($e);
            return $this->errorResponse(api_message('failed_to_enroll_user'), 500);
        }
    }

    /**
     * Get enrolled users for a course.
     */
    public function enrolledUsers(Request $request, Course $course)
    {
        if (! app(LessonAccessService::class)->canManageCourse($request->user(), $course)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        $enrollments = $course->enrollments()
            ->with(['user:id,name,email,profile_image'])
            ->orderBy('enrolled_at', 'desc')
            ->paginate(Pagination::perPage($request));

        return $this->successResponse($enrollments, api_message('enrolled_users_retrieved_successfully'));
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
            return $this->errorResponse(api_message('user_is_already_enrolled_in_this_course'), 400);
        }

        try {
            $enrollment = app(EnrollmentService::class)->grantCurrentYear(
                $student,
                $course,
                $validated['status'] ?? 'active'
            );

            return $this->successResponse($enrollment, api_message('user_force_enrolled_successfully'), 201);
        } catch (\Exception $e) {
            report($e);
            return $this->errorResponse(api_message('failed_to_force_enroll_user'), 500);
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
            return $this->successResponse($course, api_message('course_force_published_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_force_publish_course'), 500);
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
            return $this->successResponse($course, api_message('course_featured_status_updated_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_update_featured_status'), 500);
        }
    }

    private function canViewCourse(Request $request, Course $course): bool
    {
        $user = $request->user('sanctum') ?? $request->user();
        $access = app(LessonAccessService::class);

        if ($access->canManageCourse($user, $course)) {
            return true;
        }

        if ($user && $access->isEnrolled($user, $course) && $course->isPublished()) {
            return true;
        }

        if (RoleHelper::isStudent($user)) {
            return $access->studentCourseVisible($user, $course);
        }

        return $course->isPubliclyListed();
    }

    private function courseDetailResponse(Request $request, Course $course)
    {
        $response = $this->successResponse($course, api_message('course_retrieved_successfully'));
        if (RoleHelper::isStudent($request->user('sanctum') ?? $request->user())) {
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
            return $this->errorResponse(api_message('level_must_belong_to_the_selected_educational_stage'), 422);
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
