<?php

namespace App\Http\Controllers\Api;

use App\Actions\Courses\DeleteLesson;
use App\Http\Controllers\Controller;
use App\Http\Resources\LessonResource;
use App\Models\Lesson;
use App\Models\Course;
use App\Models\Quiz;
use App\Services\EnrollmentService;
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

    public function __construct(
        private EnrollmentService $enrollments,
        private LessonAccessService $access,
        private TranslationWriteService $translations,
        private TranslationApiHelper $translationApi,
    ) {
    }

    /**
     * Display a listing of the lessons.
     */
    public function index(Request $request)
    {
        $query = Lesson::with(['course:id,title,instructor_id,language_code']);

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
            \App\Support\LocaleListing::searchAnyTranslation($query, ['title', 'description'], (string) $search);
        }

        \App\Support\LocaleListing::constrainLessons($query);

        // Sorting
        Pagination::sort($query, $request, ['title', 'order_index', 'duration_minutes', 'created_at'], 'order_index', 'asc');

        $lessons = $query->paginate(Pagination::perPage($request));
        $user = $request->user('sanctum') ?? $request->user();
        $forPublic = ! RoleHelper::isAdmin($user) && ! RoleHelper::isTeacher($user);
        $this->translationApi->presentLessons($lessons, $request, $forPublic);
        $this->translationApi->presentNestedLoaded($lessons, $request, $forPublic);
        if ($forPublic) {
            $lessons->getCollection()->each(fn (Lesson $lesson) => $lesson->hideBodyFields());
        }

        return $this->successResponse(LessonResource::payload($lessons), api_message('lessons_retrieved_successfully'));
    }

    /**
     * Store a newly created lesson.
     */
    public function store(\App\Http\Requests\StoreLessonRequest $request, $course = null)
    {
        $validated = $request->validated();

        $translations = NestedTranslations::pull($validated);

        DB::beginTransaction();
        try {
            // Get course_id from route parameter if not in request
            if ($course && !isset($validated['course_id'])) {
                $validated['course_id'] = is_object($course) ? $course->id : $course;
            }

            $courseModel = Course::find($validated['course_id'] ?? null);
            if (! $courseModel || ! $this->access->canManageCourse($request->user(), $courseModel)) {
                DB::rollBack();
                return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
            }
            if ($this->access->cannotPublishContent($request->user(), $validated)) {
                DB::rollBack();

                return $this->errorResponse(api_message('teacher_account_is_pending_approval'), 403);
            }
            $validated['slug'] = Slug::unique(
                \App\Support\NestedTranslations::defaultText($translations, 'title'),
                fn ($slug) => Lesson::where('slug', $slug)->exists(),
                'lesson'
            );

            // Set default order_index if not provided
            if (!isset($validated['order_index'])) {
                $maxOrder = Lesson::where('course_id', $validated['course_id'])->max('order_index') ?? 0;
                $validated['order_index'] = $maxOrder + 1;
            }

            $validated['title'] = \App\Support\NestedTranslations::defaultText($translations, 'title');
            $this->clearUploadedVideoWhenUrlIsExternal($validated);
            $lesson = Lesson::create($validated);
            $this->translations->syncLesson($lesson, $translations);
            $lesson->load('course:id,title');

            if ($lesson->type === 'quiz') {
                $this->syncLessonQuiz($lesson, $request->input('quiz_id'));
                $this->publishLessonQuizIfNeeded($lesson);
                $this->loadLessonQuiz($lesson);
            }

            // Update course stats
            $courseModel = Course::find($validated['course_id']);
            if ($courseModel) {
                $this->enrollments->refreshCourseStats($courseModel);
            }

            DB::commit();
            return $this->successResponse(LessonResource::payload($lesson), api_message('lesson_created_successfully'), 201);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_create_lesson'), 500);
        }
    }

    /**
     * Display the specified lesson.
     */
    public function show(Request $request, Lesson $lesson)
    {
        $user = $request->user('sanctum') ?? $request->user();
        $access = $this->access;
        if (! $access->canManageCourse($user, $lesson->course) && ! $lesson->isPublished()) {
            return $this->errorResponse(api_message('lesson_not_found'), 404);
        }
        if (! $access->canReadLesson($user, $lesson)) {
            return $this->errorResponse(api_message('user_does_not_have_access_to_this_lesson'), 403);
        }

        if ($lesson->video_provider && $lesson->video_asset_id) {
            $lesson->makeHidden(['video_url']);
        }

        $this->loadLessonQuiz($lesson);
        $lesson->setAttribute('quiz_id', $lesson->quiz?->id);
        if ($user) {
            $lesson->setAttribute('user_progress', $lesson->getProgressForUser($user->id));
            if ($access->isEnrolled($user, $lesson->course)) {
                $lesson->course->enrollments()->where('user_id', $user->id)->update(['last_accessed_at' => now()]);
            }
        }

        $lesson->load('course:id,title,instructor_id,language_code');
        $forPublic = ! $this->access->canManageCourse($user, $lesson->course);
        $lesson = $this->translationApi->presentLessonModel($lesson, $request, $forPublic);
        if ($forPublic && ! \App\Support\LocaleListing::courseHasLocale($lesson)) {
            $enrolled = $user && $lesson->course && $this->enrollments->isEnrolledById((int) $user->id, $lesson->course);
            if (! $enrolled) {
                return $this->errorResponse(api_message('lesson_not_found'), 404);
            }
        }

        return $this->successResponse(LessonResource::payload($lesson), api_message('lesson_retrieved_successfully'));
    }

    /**
     * Update the specified lesson.
     */
    public function update(\App\Http\Requests\UpdateLessonRequest $request, $course, $lesson = null)
    {
        if ($lesson === null) {
            $lesson = Lesson::findOrFail($course);
        } elseif (! $lesson instanceof Lesson) {
            $lesson = Lesson::findOrFail($lesson);
        }
        $lesson->loadMissing('course');
        if (! $this->access->canManageCourse($request->user(), $lesson->course)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        $validated = $request->validated();

        if ($this->access->cannotPublishContent($request->user(), $validated)) {
            return $this->errorResponse(api_message('teacher_account_is_pending_approval'), 403);
        }

        $translations = NestedTranslations::pull($validated);

        DB::beginTransaction();
        try {
            // Update published_at if status changed to published
            if (isset($validated['status']) && $validated['status'] === 'published' && !$lesson->published_at) {
                $validated['published_at'] = now();
            }

            $this->clearUploadedVideoWhenUrlIsExternal($validated);
            $lesson->update($validated);
            $this->translations->syncLesson($lesson, $translations);
            $lesson->load('course:id,title');

            if (($validated['type'] ?? $lesson->type) === 'quiz') {
                $mayPublish = ! $this->access->cannotPublishContent($request->user(), ['status' => 'published']);
                $this->syncLessonQuiz($lesson, $request->input('quiz_id'), $mayPublish);
                $this->publishLessonQuizIfNeeded($lesson, $mayPublish);
                $this->loadLessonQuiz($lesson);
            }

            DB::commit();
            return $this->successResponse(LessonResource::payload($lesson), api_message('lesson_updated_successfully'));
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_update_lesson'), 500);
        }
    }

    /**
     * Remove the specified lesson.
     */
    public function destroy(Request $request, DeleteLesson $deleteLesson, $course, $lesson = null)
    {
        if ($lesson === null) {
            $lesson = Lesson::findOrFail($course);
        } elseif (! $lesson instanceof Lesson) {
            $lesson = Lesson::findOrFail($lesson);
        }
        $lesson->loadMissing('course');
        if ($request->user()->cannot('delete', $lesson)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        try {
            if ($refusal = $deleteLesson->handle($lesson)) {
                return $this->errorResponse($refusal, 422);
            }

            return $this->successResponse(null, api_message('lesson_deleted_successfully'));
        } catch (\Exception $e) {
            report($e);

            return $this->errorResponse(api_message('failed_to_delete_lesson'), 500);
        }
    }

    /**
     * Get lessons by course.
     */
    public function byCourse(Request $request, $courseId)
    {
        $course = Course::findOrFail($courseId);
        $user = $request->user('sanctum') ?? $request->user();
        $access = $this->access;
        $manager = $access->canManageCourse($user, $course);
        if (! $manager) {
            $visibleCourse = $course->isPublished() && (
                ($user && $access->isEnrolled($user, $course))
                || $course->isPubliclyListed()
            );
            if (! $visibleCourse) {
                return $this->errorResponse(api_message('course_not_found'), 404);
            }
        }

        $query = Lesson::with(['quiz:id,lesson_id,title,type'])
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

        $this->translationApi->presentLessons($lessons, $request, $user === null);
        $this->translationApi->presentNestedLoaded($lessons, $request, $user === null);
        if (! $manager) {
            $lessons->each(fn (Lesson $lesson) => $lesson->hideBodyFields());
        }

        return $this->successResponse(LessonResource::payload($lessons), api_message('course_lessons_retrieved_successfully'));
    }

    /**
     * Get lessons by type.
     */
    public function byType(Request $request, $type)
    {
        $user = $request->user('sanctum') ?? $request->user();
        $query = Lesson::with(['course:id,title,language_code,instructor_id,status,published_at'])
            ->where('type', $type)
            ->orderBy('created_at', 'desc');
        if (RoleHelper::isTeacher($user) && ! RoleHelper::isAdmin($user)) {
            $query->whereHas('course', fn ($q) => $q->where('instructor_id', $user->id));
        } elseif (! RoleHelper::isAdmin($user)) {
            $this->scopeVisibleLessons($query, $user);
        }
        $lessons = $query->paginate(Pagination::perPage($request));
        $this->translationApi->presentLessons($lessons, $request, $user === null);
        $this->translationApi->presentNestedLoaded($lessons, $request, $user === null);
        if (! RoleHelper::isAdmin($user) && ! RoleHelper::isTeacher($user)) {
            $lessons->getCollection()->each(fn (Lesson $lesson) => $lesson->hideBodyFields());
        }

        return $this->successResponse(LessonResource::payload($lessons), api_message('lessons_by_type_retrieved_successfully'));
    }

    /**
     * Reorder lessons within a course.
     */
    public function reorder(Request $request, Course $course)
    {
        if (! $this->access->canManageCourse($request->user(), $course)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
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
            return $this->successResponse(null, api_message('lessons_reordered_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_reorder_lessons'), 500);
        }
    }

    /**
     * Get next lesson in course.
     */
    public function next(Request $request, Lesson $lesson)
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (! $this->access->canReadLesson($user, $lesson)) {
            return $this->errorResponse(api_message('user_does_not_have_access_to_this_lesson'), 403);
        }

        $nextLesson = $lesson->getNextLesson();
        
        if (!$nextLesson) {
            return $this->successResponse(null, api_message('no_next_lesson_found'));
        }

        if (! $this->access->canManageCourse($user, $lesson->course) && ! $nextLesson->isPublished()) {
            return $this->successResponse(null, api_message('no_next_lesson_found'));
        }

        $nextLesson->load(['quiz:id,lesson_id,title,type']);
        if (! $this->access->canReadLesson($user, $nextLesson)) {
            $nextLesson->hideBodyFields();
        }
        
        return $this->successResponse(LessonResource::payload($nextLesson), api_message('next_lesson_retrieved_successfully'));
    }

    /**
     * Get previous lesson in course.
     */
    public function previous(Request $request, Lesson $lesson)
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (! $this->access->canReadLesson($user, $lesson)) {
            return $this->errorResponse(api_message('user_does_not_have_access_to_this_lesson'), 403);
        }

        $previousLesson = $lesson->getPreviousLesson();
        
        if (!$previousLesson) {
            return $this->successResponse(null, api_message('no_previous_lesson_found'));
        }

        if (! $this->access->canManageCourse($user, $lesson->course) && ! $previousLesson->isPublished()) {
            return $this->successResponse(null, api_message('no_previous_lesson_found'));
        }

        $previousLesson->load(['quiz:id,lesson_id,title,type']);
        if (! $this->access->canReadLesson($user, $previousLesson)) {
            $previousLesson->hideBodyFields();
        }
        
        return $this->successResponse(LessonResource::payload($previousLesson), api_message('previous_lesson_retrieved_successfully'));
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
            return $this->successResponse(LessonResource::payload($lesson), api_message('lesson_force_published_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_force_publish_lesson'), 500);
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
            $lesson->where('is_preview', true);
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
                    'description',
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
    private function publishLessonQuizIfNeeded(Lesson $lesson, bool $mayPublish = true): void
    {
        if (! $mayPublish || $lesson->type !== 'quiz' || ! $lesson->is_published) {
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
    private function syncLessonQuiz(Lesson $lesson, ?int $quizId = null, bool $mayPublish = true): void
    {
        if ($quizId) {
            Quiz::where('id', $quizId)->where('course_id', $lesson->course_id)->update([
                'lesson_id' => $lesson->id,
                'type' => 'lesson',
            ]);

            $this->publishLessonQuizIfNeeded($lesson, $mayPublish);

            return;
        }

        $existing = Quiz::where('lesson_id', $lesson->id)->first();
        if ($existing) {
            $this->publishLessonQuizIfNeeded($lesson, $mayPublish);

            return;
        }

        $publish = $mayPublish && $lesson->is_published;
        $quiz = Quiz::create([
            'title' => $lesson->title,
            'description' => $lesson->description,
            'course_id' => $lesson->course_id,
            'lesson_id' => $lesson->id,
            'type' => 'lesson',
            'status' => $publish ? 'published' : 'draft',
            'published_at' => $publish ? now() : null,
            'max_attempts' => 3,
            'passing_score' => 60,
        ]);

        $lesson->loadMissing('translations');
        $nested = [];
        foreach ($lesson->translations as $row) {
            $nested[$row->locale] = [
                'title' => $row->title,
                'description' => $row->description,
            ];
        }
        $this->translations->syncQuiz($quiz, $nested);
    }

    private function clearUploadedVideoWhenUrlIsExternal(array &$validated): void
    {
        $url = $validated['video_url'] ?? null;
        if (! is_string($url) || ! preg_match('#^https?://#i', $url)) {
            return;
        }

        $validated['video_provider'] = null;
        $validated['video_asset_id'] = null;
    }
}
