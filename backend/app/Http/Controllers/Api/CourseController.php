<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Traits\ApiResponse;
use App\Rules\EducationalStageBelongsToSchoolType;
use App\Services\LessonAccessService;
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
        $forPublic = ! RoleHelper::isAdmin($user) && ! (RoleHelper::isTeacher($user) && $request->boolean('mine'));
        $instructorColumns = $forPublic ? 'instructor:id,name,profile_image' : 'instructor:id,name,email,profile_image';

        $query = Course::with([
            $instructorColumns,
            'educationalStage:id,name,name_ar,name_en',
            'schoolType:id,name,name_ar,name_en',
            'level:id,name,name_ar,name_en,level_number',
            'subject:id,name,name_ar,name_en',
            'language:code,name,native_name,is_rtl',
            'currency:id,code,symbol,symbol_ar',
        ]);

        if (! RoleHelper::isAdmin($user)) {
            if (RoleHelper::isTeacher($user) && $request->boolean('mine')) {
                $query->where('instructor_id', $user->id);
            } elseif ($request->boolean('enrolled')) {
                $query->published();
            } else {
                $query->publiclyListed();
            }
        }

        // Filters - only apply if value is not null/empty
        if ($request->filled('instructor_id')) {
            $query->where('instructor_id', $request->instructor_id);
        }

        if ($request->filled('educational_stage_id')) {
            $query->where('educational_stage_id', $request->educational_stage_id);
        }

        if ($request->filled('school_type_id')) {
            $query->where('school_type_id', $request->school_type_id);
        }

        if ($request->filled('level_id')) {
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
            $query->whereHas('enrollments', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        Pagination::sort($query, $request, ['title', 'title_ar', 'title_en', 'price', 'rating', 'students_count', 'status', 'created_at']);

        $courses = $query->paginate(Pagination::perPage($request));

        TranslationApiHelper::eagerLoadCourseTranslations($courses);
        $courses->setCollection(
            TranslationApiHelper::presentCourses($courses->getCollection(), $request, $forPublic)
        );

        // For public listings, exclude description fields to reduce payload
        if ($request->get('exclude_description', false)) {
            $courses->getCollection()->transform(function ($course) {
                $course->makeHidden(['description', 'html_description', 'description_ar', 'description_en']);
                if (is_array($course->translation ?? null)) {
                    $translation = $course->translation;
                    unset($translation['description']);
                    $course->setAttribute('translation', $translation);
                }

                return $course;
            });
        }

        return $this->successResponse($courses, 'Courses retrieved successfully');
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
        $validated = $request->validate(array_merge([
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
            'pricing_type' => 'required|in:free,paid,subscription',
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
        ], app(TranslationWriteService::class)->nestedTranslationRules(['title', 'description'], 65535)));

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
                return $this->validationErrorResponse(['instructor_id' => ['The instructor id field is required.']]);
            }

            if (($validated['status'] ?? 'draft') === 'published' && RoleHelper::isTeacher($user) && ! $user->isApprovedTeacher()) {
                return $this->errorResponse('Teacher account is pending approval', 403);
            }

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
            app(TranslationWriteService::class)->syncCourse($course, $validated, $translations);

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
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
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

        $this->loadAndPresentCourse($request, $course);

        return $this->successResponse($course, 'Course retrieved successfully');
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

        $this->loadAndPresentCourse($request, $course);

        return $this->successResponse($course, 'Course retrieved successfully');
    }

    private function loadAndPresentCourse(Request $request, Course $course): void
    {
        $manager = TranslationApiHelper::canManageCourse($request, $course);
        $instructorColumns = $manager ? 'instructor:id,name,email,profile_image' : 'instructor:id,name,profile_image';

        $course->load([
            $instructorColumns,
            'educationalStage:id,name,name_ar,name_en',
            'schoolType:id,name,name_ar,name_en',
            'level:id,name,name_ar,name_en,level_number',
            'subject:id,name,name_ar,name_en',
            'language:code,name,native_name,is_rtl',
            'educationalPaths:id,name,name_ar,name_en,educational_stage_id',
            'lessons' => function ($query) use ($manager) {
                $query->orderBy('order_index');
                if (! $manager) {
                    $query->published()->select([
                        'id', 'course_id', 'title', 'title_ar', 'title_en', 'description', 'description_ar', 'description_en',
                        'slug', 'type', 'duration_minutes', 'order_index', 'is_preview', 'is_free', 'is_published', 'status',
                    ]);
                }
            },
            'quizzes' => function ($query) use ($manager) {
                if (! $manager) {
                    $query->published()->select([
                        'id', 'course_id', 'lesson_id', 'title', 'title_ar', 'title_en', 'type', 'status', 'time_limit_minutes', 'passing_score',
                    ]);
                }
            },
        ]);
        $course->loadCount(['enrollments as active_enrollments_count' => fn ($query) => $query->where('status', 'active')]);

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
    }

    /**
     * Get related courses.
     */
    public function related(Request $request)
    {
        $courseId = $request->get('course_id');
        $include = $request->get('include', '');

        if (!$courseId) {
            return $this->errorResponse('Course ID is required', 400);
        }

        // Get the current course to find related courses
        $limit = max(1, min(20, (int) $request->get('limit', 5)));
        $currentCourse = Course::find($courseId);
        if (!$currentCourse || ! $this->canViewCourse($request, $currentCourse)) {
            return $this->errorResponse('Course not found', 404);
        }

        $query = Course::where('id', '!=', $courseId)->publiclyListed();

        // Find related courses by subject, level, or educational stage
        $query->where(function ($q) use ($currentCourse) {
            $q->where('subject_id', $currentCourse->subject_id)
              ->orWhere('level_id', $currentCourse->level_id)
              ->orWhere('educational_stage_id', $currentCourse->educational_stage_id);
        });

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

        return $this->successResponse($relatedCourses, 'Related courses retrieved successfully');
    }

    /**
     * Update the specified course.
     */
    public function update(Request $request, Course $course)
    {
        $validated = $request->validate(array_merge([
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
            'pricing_type' => 'sometimes|required|in:free,paid,subscription',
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
        ], app(TranslationWriteService::class)->nestedTranslationRules(['title', 'description'], 65535)));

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
                return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
            }

            if (RoleHelper::isTeacher($user)) {
                unset($validated['instructor_id']);
                if (($validated['status'] ?? null) === 'published' && ! $user->isApprovedTeacher()) {
                    DB::rollBack();
                    return $this->errorResponse('Teacher account is pending approval', 403);
                }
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
            app(TranslationWriteService::class)->syncCourse($course, $validated, $translations);
            $course->updateStats();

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
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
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
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }
        if (in_array($action, ['feature', 'unfeature'], true) && ! RoleHelper::isAdmin($user)) {
            return $this->errorResponse('Only admins can feature courses.', 403);
        }
        if ($action === 'publish' && RoleHelper::isTeacher($user) && ! $user->isApprovedTeacher()) {
            return $this->errorResponse('Teacher account is pending approval', 403);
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

        return $this->successResponse(['action' => $action, 'affected_count' => $courses->count()], 'Bulk operation completed');
    }

    /**
     * Get courses by instructor.
     */
    public function byInstructor(Request $request, $instructorId)
    {
        $user = $request->user('sanctum');
        $queryPublishedOnly = ! RoleHelper::isAdmin($user) && (! RoleHelper::isTeacher($user) || (int) $user->id !== (int) $instructorId);

        $courses = Course::with([
            'educationalStage:id,name,name_ar,name_en',
            'schoolType:id,name,name_ar,name_en',
            'level:id,name,name_ar,name_en,level_number',
            'subject:id,name,name_ar,name_en'
        ])
        ->where('instructor_id', $instructorId)
        ->when($queryPublishedOnly, fn ($query) => $query->where('status', 'published'))
        ->orderBy('created_at', 'desc')
        ->get();

        return $this->successResponse($courses, 'Instructor courses retrieved successfully');
    }

    /**
     * Get featured courses.
     */
    public function featured()
    {
        $courses = Course::with([
            'instructor:id,name,profile_image',
            'educationalStage:id,name,name_ar,name_en',
            'schoolType:id,name,name_ar,name_en',
            'level:id,name,name_ar,name_en,level_number',
            'subject:id,name,name_ar,name_en'
        ])
        ->featured()
        ->publiclyListed()
        ->orderBy('sort_order')
        ->limit(10)
        ->get();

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

        DB::beginTransaction();
        try {
            $enrollment = $course->enrollments()->create([
                'user_id' => $userId,
                'status' => 'active',
                'enrolled_at' => now(),
            ]);

            $course->update(['students_count' => $course->students_count + 1]);

            DB::commit();
            return $this->successResponse($enrollment, 'User enrolled successfully', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to enroll user: ' . $e->getMessage(), 500);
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
            ->paginate(Pagination::perPage($request));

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

        // Check if already enrolled
        if ($course->isEnrolledBy($userId)) {
            return $this->errorResponse('User is already enrolled in this course', 400);
        }

        DB::beginTransaction();
        try {
            $enrollment = $course->enrollments()->create([
                'user_id' => $userId,
                'status' => $validated['status'] ?? 'active',
                'enrolled_at' => now(),
            ]);

            $course->update(['students_count' => $course->students_count + 1]);

            DB::commit();
            return $this->successResponse($enrollment, 'User force enrolled successfully', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to force enroll user: ' . $e->getMessage(), 500);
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

        if ($user && $access->isEnrolled($user, $course) && $course->isPublished()) {
            return true;
        }

        return $course->isPubliclyListed();
    }
}
