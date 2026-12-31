<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Support\Pagination;
use App\Traits\ApiResponse;
use App\Rules\EducationalStageBelongsToSchoolType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SecureCourseController extends Controller
{
    use ApiResponse;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->middleware('sanitize.input');
        $this->middleware('role:admin,instructor')->only(['store', 'update', 'destroy']);
    }

    /**
     * Display a listing of the courses with proper access control.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Course::with([
            'instructor:id,name,email',
            'educationalStage:id,name',
            'schoolType:id,name',
            'level:id,name,level_number',
            'subject:id,name'
        ]);

        // Non-admin users can only see published courses or their own courses
        if (!$user->is_admin) {
            $query->where(function ($q) use ($user) {
                $q->where('status', 'published')
                  ->orWhere('instructor_id', $user->id);
            });
        }

        // Apply filters with validation
        $this->applyFilters($query, $request);

        // Sorting with validation
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        if (in_array($sortBy, ['title', 'price', 'rating', 'students_count', 'created_at'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination with limits
        $perPage = Pagination::perPage($request);
        $courses = $query->paginate($perPage);

        return $this->successResponse($courses, api_message('courses_retrieved_successfully'));
    }

    /**
     * Store a newly created course with enhanced security.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'prohibited',
            'title_ar' => 'prohibited',
            'title_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'description_en' => 'prohibited',
            'translations' => 'required|array',
            'translations.*.title' => 'nullable|string|max:255',
            'translations.*.description' => 'nullable|string|max:5000',
            'thumbnail' => 'nullable|url|max:500',
            'thumbnail_alt' => 'nullable|string|max:500',
            'cover_image' => 'nullable|url|max:500',
            'instructor_id' => 'required|exists:users,id',
            'educational_stage_id' => ['required', 'exists:educational_stages,id', new EducationalStageBelongsToSchoolType($request->school_type_id)],
            'school_type_id' => 'required|exists:school_types,id',
            'level_id' => 'required|exists:levels,id',
            'subject_id' => 'required|exists:subjects,id',
            'price' => 'required|numeric|min:0|max:99999.99',
            'sale_price' => 'nullable|numeric|min:0|max:99999.99',
            'pricing_type' => 'required|in:free,paid,subscription',
            'duration_hours' => 'nullable|integer|min:0|max:1000',
            'is_featured' => 'boolean',
            'is_certificate_available' => 'boolean',
            'certificate_template' => 'nullable|string|max:10000',
            'tags' => 'nullable|array|max:20',
            'tags.*' => 'string|max:50',
            'prerequisites' => 'nullable|array|max:10',
            'prerequisites.*' => 'string|max:255',
            'learning_objectives' => 'nullable|array|max:20',
            'learning_objectives.*' => 'string|max:255',
            'target_audience' => 'nullable|array|max:10',
            'target_audience.*' => 'string|max:255',
        ]);

        // Security check: Only admin can assign other instructors
        $user = $request->user();
        if (!$user->is_admin && $validated['instructor_id'] !== $user->id) {
            return $this->errorResponse(api_message('you_can_only_create_courses_for_yourself'), 403);
        }

        // Security check: Only admin can create featured courses
        if (isset($validated['is_featured']) && $validated['is_featured'] && !$user->is_admin) {
            $validated['is_featured'] = false;
        }

        DB::beginTransaction();
        try {
            $translations = $validated['translations'] ?? [];
            unset($validated['translations']);
            $validated['title'] = \App\Support\NestedTranslations::defaultText($translations, 'title');
            // Generate secure slug
            $baseSlug = Str::slug($validated['title']);
            $slug = $baseSlug;
            $counter = 1;
            
            while (Course::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }
            
            $validated['slug'] = $slug;
            $validated['status'] = 'draft'; // Always start as draft
            $validated['published_at'] = null;

            $course = Course::create($validated);
            app(\App\Services\TranslationWriteService::class)->syncCourse($course, $translations);
            $course->load([
                'instructor:id,name,email',
                'educationalStage:id,name',
                'schoolType:id,name',
                'level:id,name,level_number',
                'subject:id,name'
            ]);

            DB::commit();
            return $this->successResponse($course, api_message('course_created_successfully'), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_create_course'), 500);
        }
    }

    /**
     * Display the specified course with access control.
     */
    public function show(Course $course)
    {
        $user = request()->user();
        
        // Check access permissions
        if (!$this->canAccessCourse($course, $user)) {
            return $this->errorResponse(api_message('access_denied'), 403);
        }

        $course->load([
            'instructor:id,name,email,profile_image',
            'educationalStage:id,name',
            'schoolType:id,name',
            'level:id,name,level_number',
            'subject:id,name',
            'lessons' => function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where('status', 'published')
                      ->orWhere('is_preview', true);
                    
                    // Instructor can see all their lessons
                    if ($user && $course->instructor_id === $user->id) {
                        $q->orWhere('status', 'draft');
                    }
                })->orderBy('order_index');
            },
            'quizzes' => function ($query) use ($user) {
                $query->where('status', 'published');
                
                // Instructor can see all their quizzes
                if ($user && $course->instructor_id === $user->id) {
                    $query->orWhere('status', 'draft');
                }
            }
        ]);

        return $this->successResponse($course, api_message('course_retrieved_successfully'));
    }

    /**
     * Update the specified course with enhanced security.
     */
    public function update(Request $request, Course $course)
    {
        $user = $request->user();
        
        // Check ownership
        if (!$user->is_admin && $course->instructor_id !== $user->id) {
            return $this->errorResponse(api_message('access_denied'), 403);
        }

        $validated = $request->validate([
            'title' => 'prohibited',
            'title_ar' => 'prohibited',
            'title_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'description_en' => 'prohibited',
            'translations' => 'sometimes|array',
            'translations.*.title' => 'nullable|string|max:255',
            'translations.*.description' => 'nullable|string|max:5000',
            'thumbnail' => 'nullable|url|max:500',
            'thumbnail_alt' => 'nullable|string|max:500',
            'cover_image' => 'nullable|url|max:500',
            'instructor_id' => 'sometimes|required|exists:users,id',
            'educational_stage_id' => ['sometimes', 'required', 'exists:educational_stages,id', new EducationalStageBelongsToSchoolType($request->school_type_id ?: $course->school_type_id)],
            'school_type_id' => 'sometimes|required|exists:school_types,id',
            'level_id' => 'sometimes|required|exists:levels,id',
            'subject_id' => 'sometimes|required|exists:subjects,id',
            'price' => 'sometimes|required|numeric|min:0|max:99999.99',
            'sale_price' => 'nullable|numeric|min:0|max:99999.99',
            'pricing_type' => 'sometimes|required|in:free,paid,subscription',
            'status' => 'sometimes|required|in:draft,published,archived',
            'duration_hours' => 'nullable|integer|min:0|max:1000',
            'is_featured' => 'boolean',
            'is_certificate_available' => 'boolean',
            'certificate_template' => 'nullable|string|max:10000',
            'tags' => 'nullable|array|max:20',
            'tags.*' => 'string|max:50',
            'prerequisites' => 'nullable|array|max:10',
            'prerequisites.*' => 'string|max:255',
            'learning_objectives' => 'nullable|array|max:20',
            'learning_objectives.*' => 'string|max:255',
            'target_audience' => 'nullable|array|max:10',
            'target_audience.*' => 'string|max:255',
        ]);

        // Security checks
        if (isset($validated['instructor_id']) && !$user->is_admin && $validated['instructor_id'] !== $user->id) {
            return $this->errorResponse(api_message('you_can_only_assign_yourself_as_instructor'), 403);
        }

        if (isset($validated['is_featured']) && $validated['is_featured'] && !$user->is_admin) {
            $validated['is_featured'] = false;
        }

        // Prevent changing published courses to draft if they have enrollments
        if (isset($validated['status']) && $validated['status'] === 'draft' && 
            $course->status === 'published' && $course->enrollments()->count() > 0) {
            return $this->errorResponse(api_message('cannot_change_published_course_to_draft_when_it_has_enrollments'), 422);
        }

        DB::beginTransaction();
        try {
            // Update slug if title changed
            $translations = $validated['translations'] ?? null;
            unset($validated['translations']);
            $defaultTitle = \App\Support\NestedTranslations::defaultText(is_array($translations) ? $translations : null, 'title');
            if ($defaultTitle !== '' && $defaultTitle !== $course->title) {
                $baseSlug = Str::slug($defaultTitle);
                $slug = $baseSlug;
                $counter = 1;
                
                while (Course::where('slug', $slug)->where('id', '!=', $course->id)->exists()) {
                    $slug = $baseSlug . '-' . $counter;
                    $counter++;
                }
                
                $validated['slug'] = $slug;
            }

            // Update published_at if status changed to published
            if (isset($validated['status']) && $validated['status'] === 'published' && !$course->published_at) {
                $validated['published_at'] = now();
            }

            $course->update($validated);
            app(\App\Services\TranslationWriteService::class)->syncCourse($course, is_array($translations) ? $translations : null);
            $course->updateStats();
            
            $course->load([
                'instructor:id,name,email',
                'educationalStage:id,name',
                'schoolType:id,name',
                'level:id,name,level_number',
                'subject:id,name'
            ]);

            DB::commit();
            return $this->successResponse($course, api_message('course_updated_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_update_course'), 500);
        }
    }

    /**
     * Remove the specified course with safety checks.
     */
    public function destroy(Course $course)
    {
        $user = request()->user();
        
        // Check ownership
        if (!$user->is_admin && $course->instructor_id !== $user->id) {
            return $this->errorResponse(api_message('access_denied'), 403);
        }

        // Safety check: Prevent deletion of courses with enrollments
        if ($course->enrollments()->count() > 0) {
            return $this->errorResponse(api_message('cannot_delete_course_with_active_enrollments_archive_it_instead'), 422);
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

    /**
     * Check if user can access the course
     */
    private function canAccessCourse(Course $course, $user): bool
    {
        if (!$user) return false;
        
        // Admin can access all courses
        if ($user->is_admin) return true;
        
        // Instructor can access their own courses
        if ($course->instructor_id === $user->id) return true;
        
        // Published courses are accessible to everyone
        if ($course->status === 'published') return true;
        
        // Enrolled users can access the course
        if ($course->isEnrolledBy($user->id)) return true;
        
        return false;
    }

    /**
     * Apply filters with validation
     */
    private function applyFilters($query, Request $request): void
    {
        // Validate and apply filters
        if ($request->has('instructor_id') && is_numeric($request->instructor_id)) {
            $query->where('instructor_id', $request->instructor_id);
        }

        if ($request->has('educational_stage_id') && is_numeric($request->educational_stage_id)) {
            $query->where('educational_stage_id', $request->educational_stage_id);
        }

        if ($request->has('school_type_id') && is_numeric($request->school_type_id)) {
            $query->where('school_type_id', $request->school_type_id);
        }

        if ($request->has('level_id') && is_numeric($request->level_id)) {
            $query->where('level_id', $request->level_id);
        }

        if ($request->has('subject_id') && is_numeric($request->subject_id)) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->has('status') && in_array($request->status, ['draft', 'published', 'archived'])) {
            $query->where('status', $request->status);
        }

        if ($request->has('pricing_type') && in_array($request->pricing_type, ['free', 'paid', 'subscription'])) {
            $query->where('pricing_type', $request->pricing_type);
        }

        if ($request->has('is_featured')) {
            $query->where('is_featured', $request->boolean('is_featured'));
        }

        if ($request->has('min_price') && $request->has('max_price') && 
            is_numeric($request->min_price) && is_numeric($request->max_price)) {
            $query->whereBetween('price', [$request->min_price, $request->max_price]);
        }

        if ($request->has('search') && strlen($request->search) >= 2) {
            $search = $request->search;
            \App\Support\LocaleListing::searchAnyTranslation($query, ['title', 'description'], (string) $search);
        }
    }
}
