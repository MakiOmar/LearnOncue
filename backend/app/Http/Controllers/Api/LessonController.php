<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Course;
use App\Models\Quiz;
use App\Services\LessonAccessService;
use App\Support\Pagination;
use App\Support\RoleHelper;
use App\Support\NestedTranslations;
use App\Support\Slug;
use App\Support\TranslationApiHelper;
use App\Services\TranslationWriteService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LessonController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the lessons.
     */
    public function index(Request $request)
    {
        $query = Lesson::with(['course:id,title,title_ar,title_en,instructor_id,language_code']);

        $user = $request->user();
        if (RoleHelper::isTeacher($user) && ! RoleHelper::isAdmin($user)) {
            $query->whereHas('course', fn ($q) => $q->where('instructor_id', $user->id));
        } elseif (! RoleHelper::isAdmin($user)) {
            $this->scopeVisibleLessons($query, $user);
        }

        // Filters
        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('is_preview')) {
            $query->where('is_preview', $request->boolean('is_preview'));
        }

        if ($request->has('is_free')) {
            $query->where('is_free', $request->boolean('is_free'));
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('title_ar', 'like', "%{$search}%")
                  ->orWhere('title_en', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'order_index');
        $sortOrder = $request->get('sort_order', 'asc');
        
        if (in_array($sortBy, ['title', 'order_index', 'duration_minutes', 'created_at'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $lessons = $query->paginate(Pagination::perPage($request));
        $user = $request->user('sanctum') ?? $request->user();
        $forPublic = ! RoleHelper::isAdmin($user) && ! RoleHelper::isTeacher($user);
        TranslationApiHelper::presentLessons($lessons, $request, $forPublic);
        if ($forPublic) {
            $lessons->getCollection()->each(fn (Lesson $lesson) => $lesson->hideBodyFields());
        }

        return $this->successResponse($lessons, 'Lessons retrieved successfully');
    }

    /**
     * Store a newly created lesson.
     */
    public function store(Request $request, $course = null)
    {
        $validated = $request->validate(array_merge([
            'title' => 'required|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'course_id' => 'nullable|exists:courses,id',
            'type' => 'required|in:text,video,live,audio,document,interactive,assignment,quiz,file',
            'content' => 'nullable|string',
            'video_url' => 'nullable|string',
            'audio_url' => 'nullable|string',
            'document_url' => 'nullable|string',
            'interactive_content' => 'nullable|string',
            'attachments' => 'nullable|array',
            'duration_minutes' => 'nullable|integer|min:0',
            'order_index' => 'nullable|integer|min:0',
            'is_preview' => 'boolean',
            'is_published' => 'boolean',
            'is_free' => 'boolean',
            'price' => 'nullable|numeric|min:0',
            'file_url' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'learning_objectives' => 'nullable|array',
            'resources' => 'nullable|array',
            'scheduled_at' => 'nullable|date|after:now',
            'quiz_id' => 'nullable|exists:quizzes,id',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['title', 'description', 'content'], 65535)));

        $translations = NestedTranslations::pull($validated);

        DB::beginTransaction();
        try {
            // Get course_id from route parameter if not in request
            if ($course && !isset($validated['course_id'])) {
                $validated['course_id'] = is_object($course) ? $course->id : $course;
            }

            $courseModel = Course::find($validated['course_id'] ?? null);
            if (! $courseModel || ! app(LessonAccessService::class)->canManageCourse($request->user(), $courseModel)) {
                DB::rollBack();
                return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
            }
            $validated['slug'] = Slug::unique(
                $validated['title_ar'] ?? $validated['title'],
                fn ($slug) => Lesson::where('slug', $slug)->exists(),
                'lesson'
            );

            // Set default order_index if not provided
            if (!isset($validated['order_index'])) {
                $maxOrder = Lesson::where('course_id', $validated['course_id'])->max('order_index') ?? 0;
                $validated['order_index'] = $maxOrder + 1;
            }

            $lesson = Lesson::create($validated);
            app(TranslationWriteService::class)->syncLesson($lesson, $validated, $translations);
            $lesson->load('course:id,title,title_ar,title_en');

            if ($lesson->type === 'quiz') {
                $this->syncLessonQuiz($lesson, $request->input('quiz_id'));
                $this->publishLessonQuizIfNeeded($lesson);
                $this->loadLessonQuiz($lesson);
            }

            // Update course stats
            $courseModel = Course::find($validated['course_id']);
            if ($courseModel) {
                $courseModel->updateStats();
            }

            DB::commit();
            return $this->successResponse($lesson, 'Lesson created successfully', 201);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create lesson: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified lesson.
     */
    public function show(Request $request, Lesson $lesson)
    {
        $user = $request->user('sanctum') ?? $request->user();
        $access = app(\App\Services\LessonAccessService::class);
        if (! $access->canManageCourse($user, $lesson->course) && ! $lesson->isPublished()) {
            return $this->errorResponse('Lesson not found', 404);
        }
        if (! $access->canReadLesson($user, $lesson)) {
            return $this->errorResponse('User does not have access to this lesson', 403);
        }

        if ($lesson->video_provider && $lesson->video_asset_id) {
            $lesson->makeHidden(['video_url']);
        }

        $this->loadLessonQuiz($lesson);
        $lesson->setAttribute('quiz_id', $lesson->quiz?->id);

        $lesson->load('course:id,title,title_ar,title_en,instructor_id,language_code');
        $forPublic = ! app(LessonAccessService::class)->canManageCourse($user, $lesson->course);
        $lesson = TranslationApiHelper::presentLessonModel($lesson, $request, $forPublic);

        return $this->successResponse($lesson, 'Lesson retrieved successfully');
    }

    /**
     * Update the specified lesson.
     */
    public function update(Request $request, $course, $lesson = null)
    {
        if ($lesson === null) {
            $lesson = Lesson::findOrFail($course);
        } elseif (! $lesson instanceof Lesson) {
            $lesson = Lesson::findOrFail($lesson);
        }
        $lesson->loadMissing('course');
        if (! app(LessonAccessService::class)->canManageCourse($request->user(), $lesson->course)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        $validated = $request->validate(array_merge([
            'title' => 'sometimes|required|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'type' => 'sometimes|required|in:text,video,live,audio,document,interactive,assignment,quiz,file',
            'content' => 'nullable|string',
            'video_url' => 'nullable|string',
            'audio_url' => 'nullable|string',
            'document_url' => 'nullable|string',
            'file_url' => 'nullable|string',
            'interactive_content' => 'nullable|string',
            'attachments' => 'nullable|array',
            'duration_minutes' => 'nullable|integer|min:0',
            'order_index' => 'nullable|integer|min:0',
            'status' => 'sometimes|required|in:draft,published,archived',
            'is_preview' => 'boolean',
            'is_published' => 'boolean',
            'is_free' => 'boolean',
            'price' => 'nullable|numeric|min:0',
            'thumbnail' => 'nullable|string',
            'learning_objectives' => 'nullable|array',
            'resources' => 'nullable|array',
            'scheduled_at' => 'nullable|date',
            'quiz_id' => 'nullable|exists:quizzes,id',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['title', 'description', 'content'], 65535)));

        $translations = NestedTranslations::pull($validated);

        DB::beginTransaction();
        try {
            // Update slug if title changed
            if (isset($validated['title']) && $validated['title'] !== $lesson->title) {
                $validated['slug'] = Slug::unique(
                    $validated['title_ar'] ?? $validated['title'],
                    fn ($slug) => Lesson::where('slug', $slug)->where('id', '!=', $lesson->id)->exists(),
                    'lesson'
                );
            }

            // Update published_at if status changed to published
            if (isset($validated['status']) && $validated['status'] === 'published' && !$lesson->published_at) {
                $validated['published_at'] = now();
            }

            $lesson->update($validated);
            app(TranslationWriteService::class)->syncLesson($lesson, $validated, $translations);
            $lesson->load('course:id,title,title_ar,title_en');

            if (($validated['type'] ?? $lesson->type) === 'quiz') {
                $this->syncLessonQuiz($lesson, $request->input('quiz_id'));
                $this->publishLessonQuizIfNeeded($lesson);
                $this->loadLessonQuiz($lesson);
            }

            DB::commit();
            return $this->successResponse($lesson, 'Lesson updated successfully');
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update lesson: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified lesson.
     */
    public function destroy(Request $request, $course, $lesson = null)
    {
        if ($lesson === null) {
            $lesson = Lesson::findOrFail($course);
        } elseif (! $lesson instanceof Lesson) {
            $lesson = Lesson::findOrFail($lesson);
        }
        $lesson->loadMissing('course');
        if (! app(LessonAccessService::class)->canManageCourse($request->user(), $lesson->course)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        DB::beginTransaction();
        try {
            $courseId = $lesson->course_id;
            $lesson->delete();

            // Update course stats
            $course = Course::find($courseId);
            if ($course) {
                $course->updateStats();
            }

            DB::commit();
            return $this->successResponse(null, 'Lesson deleted successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to delete lesson: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get lessons by course.
     */
    public function byCourse(Request $request, $courseId)
    {
        $course = Course::findOrFail($courseId);
        $user = $request->user('sanctum') ?? $request->user();
        $access = app(LessonAccessService::class);
        $manager = $access->canManageCourse($user, $course);
        if (! $manager) {
            $visibleCourse = $course->isPublished() && (
                ($user && $access->isEnrolled($user, $course))
                || $course->isPubliclyListed()
            );
            if (! $visibleCourse) {
                return $this->errorResponse('Course not found', 404);
            }
        }

        $query = Lesson::with(['quiz:id,lesson_id,title,title_ar,title_en,type'])
            ->where('course_id', $courseId)
            ->orderBy('order_index');
        if (! $manager) {
            $query->published();
        }

        $lessons = $query->get()
            ->map(function (Lesson $lesson) use ($manager) {
                if ($manager && $lesson->video_provider && $lesson->video_asset_id) {
                    $lesson->makeHidden(['video_url']);
                }

                return $lesson;
            });

        TranslationApiHelper::presentLessons($lessons, $request, $user === null);
        if (! $manager) {
            $lessons->each(fn (Lesson $lesson) => $lesson->hideBodyFields());
        }

        return $this->successResponse($lessons, 'Course lessons retrieved successfully');
    }

    /**
     * Get lessons by type.
     */
    public function byType(Request $request, $type)
    {
        $user = $request->user('sanctum') ?? $request->user();
        $query = Lesson::with(['course:id,title,title_ar,title_en,language_code,instructor_id,status,published_at'])
            ->where('type', $type)
            ->orderBy('created_at', 'desc');
        if (RoleHelper::isTeacher($user) && ! RoleHelper::isAdmin($user)) {
            $query->whereHas('course', fn ($q) => $q->where('instructor_id', $user->id));
        } elseif (! RoleHelper::isAdmin($user)) {
            $this->scopeVisibleLessons($query, $user);
        }
        $lessons = $query->get();
        TranslationApiHelper::presentLessons($lessons, $request, $user === null);
        if (! RoleHelper::isAdmin($user) && ! RoleHelper::isTeacher($user)) {
            $lessons->each(fn (Lesson $lesson) => $lesson->hideBodyFields());
        }

        return $this->successResponse($lessons, 'Lessons by type retrieved successfully');
    }

    /**
     * Reorder lessons within a course.
     */
    public function reorder(Request $request, Course $course)
    {
        if (! app(LessonAccessService::class)->canManageCourse($request->user(), $course)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        $validated = $request->validate([
            'lesson_orders' => 'required|array',
            'lesson_orders.*.id' => 'required|exists:lessons,id',
            'lesson_orders.*.order_index' => 'required|integer|min:0',
        ]);

        DB::beginTransaction();
        try {
            foreach ($validated['lesson_orders'] as $lessonOrder) {
                Lesson::where('id', $lessonOrder['id'])
                    ->where('course_id', $course->id)
                    ->update(['order_index' => $lessonOrder['order_index']]);
            }

            DB::commit();
            return $this->successResponse(null, 'Lessons reordered successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to reorder lessons: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get lesson progress for a user.
     */
    public function progress(Request $request, Lesson $lesson)
    {
        $userId = $request->user()->id;
        $progress = $lesson->getProgressForUser($userId);

        return $this->successResponse($progress, 'Lesson progress retrieved successfully');
    }

    /**
     * Update lesson progress for a user.
     */
    public function updateProgress(Request $request, Lesson $lesson)
    {
        $validated = $request->validate([
            'progress_percentage' => 'required|numeric|min:0|max:100',
            'time_spent' => 'nullable|integer|min:0',
            'watch_time' => 'nullable|integer|min:0',
        ]);

        $userId = $request->user()->id;
        $lesson->loadMissing('course');
        if (! app(LessonAccessService::class)->isEnrolled($request->user(), $lesson->course)
            && ! app(LessonAccessService::class)->canManageCourse($request->user(), $lesson->course)) {
            return $this->errorResponse('User is not enrolled in this course', 403);
        }

        DB::beginTransaction();
        try {
            $lesson->updateProgress(
                $userId,
                $validated['progress_percentage'],
                $validated['time_spent'] ?? 0,
                $validated['watch_time'] ?? 0
            );

            DB::commit();
            return $this->successResponse(null, 'Lesson progress updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update lesson progress: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Mark lesson as completed for a user.
     */
    public function complete(Request $request, Lesson $lesson)
    {
        $userId = $request->user()->id;
        $lesson->loadMissing('course');
        if (! app(LessonAccessService::class)->isEnrolled($request->user(), $lesson->course)
            && ! app(LessonAccessService::class)->canManageCourse($request->user(), $lesson->course)) {
            return $this->errorResponse('User is not enrolled in this course', 403);
        }

        DB::beginTransaction();
        try {
            $lesson->markAsCompleted($userId);

            DB::commit();
            return $this->successResponse(null, 'Lesson marked as completed successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to complete lesson: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get next lesson in course.
     */
    public function next(Request $request, Lesson $lesson)
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (! app(LessonAccessService::class)->canReadLesson($user, $lesson)) {
            return $this->errorResponse('User does not have access to this lesson', 403);
        }

        $nextLesson = $lesson->getNextLesson();
        
        if (!$nextLesson) {
            return $this->successResponse(null, 'No next lesson found');
        }

        if (! app(LessonAccessService::class)->canManageCourse($user, $lesson->course) && ! $nextLesson->isPublished()) {
            return $this->successResponse(null, 'No next lesson found');
        }

        $nextLesson->load(['quiz:id,lesson_id,title,title_ar,title_en,type']);
        if (! app(LessonAccessService::class)->canReadLesson($user, $nextLesson)) {
            $nextLesson->hideBodyFields();
        }
        
        return $this->successResponse($nextLesson, 'Next lesson retrieved successfully');
    }

    /**
     * Get previous lesson in course.
     */
    public function previous(Request $request, Lesson $lesson)
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (! app(LessonAccessService::class)->canReadLesson($user, $lesson)) {
            return $this->errorResponse('User does not have access to this lesson', 403);
        }

        $previousLesson = $lesson->getPreviousLesson();
        
        if (!$previousLesson) {
            return $this->successResponse(null, 'No previous lesson found');
        }

        if (! app(LessonAccessService::class)->canManageCourse($user, $lesson->course) && ! $previousLesson->isPublished()) {
            return $this->successResponse(null, 'No previous lesson found');
        }

        $previousLesson->load(['quiz:id,lesson_id,title,title_ar,title_en,type']);
        if (! app(LessonAccessService::class)->canReadLesson($user, $previousLesson)) {
            $previousLesson->hideBodyFields();
        }
        
        return $this->successResponse($previousLesson, 'Previous lesson retrieved successfully');
    }

    /**
     * Force publish lesson (Admin only).
     */
    public function forcePublish(Lesson $lesson)
    {
        DB::beginTransaction();
        try {
            $lesson->update([
                'status' => 'published',
                'is_published' => true,
                'published_at' => now(),
            ]);
            $this->publishLessonQuizIfNeeded($lesson->fresh());

            DB::commit();
            return $this->successResponse($lesson, 'Lesson force published successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to force publish lesson: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Force complete lesson for user (Admin only).
     */
    public function forceComplete(Request $request, Lesson $lesson)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $userId = $validated['user_id'];

        DB::beginTransaction();
        try {
            $lesson->markAsCompleted($userId);

            DB::commit();
            return $this->successResponse(null, 'Lesson force completed for user successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to force complete lesson: ' . $e->getMessage(), 500);
        }
    }

    private function scopeVisibleLessons($query, $user): void
    {
        $query->published()->whereHas('course', function ($course) use ($user) {
            $course->published();
            $course->where(function ($visible) use ($user) {
                $visible->whereHas('instructor', function ($instructor) {
                    $instructor->whereIn('role', ['teacher', 'school_teacher'])
                        ->where('approval_status', 'approved')
                        ->where('is_active', true);
                });
                if ($user) {
                    $visible->orWhereHas('enrollments', function ($enrollment) use ($user) {
                        $enrollment->where('user_id', $user->id)->where('status', 'active');
                    });
                }
            });
        })->where(function ($lesson) use ($user) {
            $lesson->where('is_preview', true)->orWhere('is_free', true);
            if ($user) {
                $lesson->orWhereHas('course.enrollments', function ($enrollment) use ($user) {
                    $enrollment->where('user_id', $user->id)->where('status', 'active');
                });
            }
        });
    }

    /**
     * Eager-load quiz metadata used by lesson and student views.
     */
    private function loadLessonQuiz(Lesson $lesson): void
    {
        $lesson->load([
            'quiz' => function ($query) {
                $query->select(
                    'id',
                    'lesson_id',
                    'title',
                    'title_ar',
                    'title_en',
                    'description',
                    'description_ar',
                    'description_en',
                    'type',
                    'time_limit_minutes',
                    'passing_score',
                    'max_attempts',
                    'status'
                )->withCount('questions');
            },
        ]);
    }

    /**
     * Publish lesson-linked quizzes when the parent lesson is published.
     */
    private function publishLessonQuizIfNeeded(Lesson $lesson): void
    {
        if ($lesson->type !== 'quiz' || ! $lesson->is_published) {
            return;
        }

        Quiz::where('lesson_id', $lesson->id)
            ->where('status', 'draft')
            ->update([
                'status' => 'published',
                'published_at' => now(),
            ]);
    }

    /**
     * Link or auto-create a quiz for quiz-type lessons.
     */
    private function syncLessonQuiz(Lesson $lesson, ?int $quizId = null): void
    {
        if ($quizId) {
            Quiz::where('id', $quizId)->where('course_id', $lesson->course_id)->update([
                'lesson_id' => $lesson->id,
                'type' => 'lesson',
            ]);

            $this->publishLessonQuizIfNeeded($lesson);

            return;
        }

        $existing = Quiz::where('lesson_id', $lesson->id)->first();
        if ($existing) {
            $this->publishLessonQuizIfNeeded($lesson);

            return;
        }

        Quiz::create([
            'title' => $lesson->title,
            'title_ar' => $lesson->title_ar,
            'title_en' => $lesson->title_en,
            'description' => $lesson->description,
            'course_id' => $lesson->course_id,
            'lesson_id' => $lesson->id,
            'type' => 'lesson',
            'status' => $lesson->is_published ? 'published' : 'draft',
            'published_at' => $lesson->is_published ? now() : null,
            'max_attempts' => 3,
            'passing_score' => 60,
        ]);
    }
}
