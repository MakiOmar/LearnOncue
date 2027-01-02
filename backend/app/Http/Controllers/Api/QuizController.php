<?php

namespace App\Http\Controllers\Api;

use App\Actions\Courses\DeleteQuiz;
use App\Http\Controllers\Controller;
use App\Http\Resources\QuizResource;
use App\Models\Course;
use App\Models\Quiz;
use App\Services\AcademicYearService;
use App\Services\LessonAccessService;
use App\Services\QuizAttemptLimitService;
use App\Support\NestedTranslations;
use App\Support\Pagination;
use App\Support\QuizQuestionPresenter;
use App\Support\TranslationApiHelper;
use App\Services\TranslationWriteService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizController extends Controller
{
    use ApiResponse;

    public function __construct(
        private LessonAccessService $access,
        private AcademicYearService $years,
        private TranslationWriteService $translations,
        private TranslationApiHelper $translationApi,
        private QuizQuestionPresenter $questions,
    ) {
    }

    /**
     * Display a listing of the quizzes.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $with = [
            'course:id,title,instructor_id,language_code',
            'lesson:id,title',
        ];
        if (\App\Support\RoleHelper::isAdmin($user) || \App\Support\RoleHelper::isTeacher($user)) {
            $with[] = 'questions:id,quiz_id,question,type,points,order_index';
        }
        $query = Quiz::with($with);

        if (\App\Support\RoleHelper::isTeacher($user) && ! \App\Support\RoleHelper::isAdmin($user)) {
            $query->where(function ($q) use ($user) {
                $q->whereHas('course', fn ($course) => $course->where('instructor_id', $user->id))
                    ->orWhereHas('lesson.course', fn ($course) => $course->where('instructor_id', $user->id));
            });
        } elseif (! \App\Support\RoleHelper::isAdmin($user)) {
            $year = $this->years->current();
            $query->published()->where(function ($visible) use ($user, $year) {
                $visible->whereHas('course.enrollments', function ($enrollment) use ($user, $year) {
                    $enrollment->where('user_id', $user->id)
                        ->whereIn('status', ['active', 'completed'])
                        ->when($year, fn ($inner) => $inner->where('academic_year', $year));
                })->orWhereHas('lesson.course.enrollments', function ($enrollment) use ($user, $year) {
                    $enrollment->where('user_id', $user->id)
                        ->whereIn('status', ['active', 'completed'])
                        ->when($year, fn ($inner) => $inner->where('academic_year', $year));
                });
            });
        }

        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        if ($request->has('lesson_id')) {
            $query->where('lesson_id', $request->lesson_id);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $search = $request->search;
            \App\Support\LocaleListing::searchAnyTranslation($query, ['title', 'description'], (string) $search);
        }

        \App\Support\LocaleListing::constrainQuizzes($query);

        Pagination::sort($query, $request, ['title', 'created_at', 'published_at']);

        $quizzes = $query->paginate(Pagination::perPage($request));
        $forPublic = ! \App\Support\RoleHelper::isAdmin($user) && ! \App\Support\RoleHelper::isTeacher($user);
        $this->translationApi->presentQuizzes($quizzes, $request, $forPublic);
        $this->translationApi->presentNestedLoaded($quizzes, $request, $forPublic);

        return $this->successResponse(QuizResource::payload($quizzes), api_message('quizzes_retrieved_successfully'));
    }

    /**
     * Store a newly created quiz.
     */
    public function store(\App\Http\Requests\StoreQuizRequest $request, ?Course $course = null)
    {
        $validated = $request->validated();

        if ($course) {
            $validated['course_id'] = $course->id;
        }

        if (empty($validated['course_id']) && empty($validated['lesson_id'])) {
            return $this->errorResponse(api_message('either_course_id_or_lesson_id_must_be_provided'), 400);
        }

        $translations = NestedTranslations::pull($validated);

        $courseModel = ! empty($validated['course_id'])
            ? Course::find($validated['course_id'])
            : \App\Models\Lesson::find($validated['lesson_id'])?->course;
        if (! $this->access->canManageQuiz($request->user(), new Quiz(['course_id' => $courseModel?->id, 'lesson_id' => $validated['lesson_id'] ?? null]))
            && ! $this->access->canManageCourse($request->user(), $courseModel)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        DB::beginTransaction();
        try {
            $validated['title'] = NestedTranslations::defaultText($translations, 'title');
            $quiz = Quiz::create($validated);
            $this->translations->syncQuiz($quiz, $translations);
            $quiz->load(['course:id,title', 'lesson:id,title']);

            DB::commit();

            return $this->successResponse(QuizResource::payload($quiz), api_message('quiz_created_successfully'), 201);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();

            report($e);
            return $this->errorResponse(api_message('failed_to_create_quiz'), 500);
        }
    }

    /**
     * Display the specified quiz.
     */
    public function show(Request $request, Quiz $quiz, QuizAttemptLimitService $limits)
    {
        $user = $request->user('sanctum') ?? auth()->user();
        $isManager = $user && $this->access->canManageQuiz($user, $quiz);

        if (! $isManager && ! $this->access->canReadQuiz($user, $quiz)) {
            return $this->errorResponse(api_message('user_does_not_have_access_to_this_quiz'), 403);
        }

        $quiz->load([
            'course:id,title,language_code,instructor_id',
            'lesson:id,title',
            'questions' => function ($query) {
                $query->with(['options' => fn ($q) => $q->orderBy('order_index')])
                    ->orderBy('order_index');
            },
        ]);

        $quiz = $this->translationApi->presentQuizModel($quiz, $request, $isManager, ! $isManager);

        if (! $isManager) {
            $quizData = $quiz->toArray();
            $quizData['questions'] = $this->questions->forStudent($quiz->questions);
            if ($user) {
                $quizData['remaining_attempts'] = $limits->remaining($quiz, $user->id);
            }

            return $this->successResponse(QuizResource::payload($quizData), api_message('quiz_retrieved_successfully'));
        }

        return $this->successResponse(QuizResource::payload($quiz), api_message('quiz_retrieved_successfully'));
    }

    /**
     * Update the specified quiz.
     */
    public function update(\App\Http\Requests\UpdateQuizRequest $request, Quiz $quiz)
    {
        $validated = $request->validated();

        if (! $this->access->canManageQuiz($request->user(), $quiz)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        if ($this->access->cannotPublishContent($request->user(), $validated)) {
            return $this->errorResponse(api_message('teacher_account_is_pending_approval'), 403);
        }

        $translations = NestedTranslations::pull($validated);

        DB::beginTransaction();
        try {
            if (isset($validated['status']) && $validated['status'] === 'published' && ! $quiz->published_at) {
                $validated['published_at'] = now();
            }

            $quiz->update($validated);
            $this->translations->syncQuiz($quiz, $translations);
            $quiz->load(['course:id,title', 'lesson:id,title']);

            DB::commit();

            return $this->successResponse(QuizResource::payload($quiz), api_message('quiz_updated_successfully'));
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();

            report($e);
            return $this->errorResponse(api_message('failed_to_update_quiz'), 500);
        }
    }

    /**
     * Remove the specified quiz.
     */
    public function destroy(Request $request, Quiz $quiz, DeleteQuiz $deleteQuiz)
    {
        if ($request->user()->cannot('delete', $quiz)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        try {
            if ($refusal = $deleteQuiz->handle($quiz)) {
                return $this->errorResponse($refusal, 422);
            }

            return $this->successResponse(null, api_message('quiz_deleted_successfully'));
        } catch (\Exception $e) {
            report($e);

            return $this->errorResponse(api_message('failed_to_delete_quiz'), 500);
        }
    }

    /**
     * Get quiz statistics.
     */
    public function stats(Request $request, Quiz $quiz)
    {
        if (! $this->access->canManageQuiz($request->user(), $quiz)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        $stats = [
            'total_attempts' => $quiz->attempts()->count(),
            'completed_attempts' => $quiz->attempts()->where('status', 'completed')->count(),
            'average_score' => $quiz->attempts()->where('status', 'completed')->avg('score') ?? 0,
            'average_percentage' => $quiz->attempts()->where('status', 'completed')->avg('percentage') ?? 0,
            'pass_rate' => 0,
            'total_questions' => $quiz->total_questions,
            'total_points' => $quiz->total_points,
        ];

        $completedAttempts = $quiz->attempts()->where('status', 'completed')->get();
        if ($completedAttempts->count() > 0) {
            $passedAttempts = $completedAttempts->filter(fn ($a) => $a->percentage >= $quiz->passing_score)->count();
            $stats['pass_rate'] = round(($passedAttempts / $completedAttempts->count()) * 100, 2);
        }

        return $this->successResponse($stats, api_message('quiz_statistics_retrieved_successfully'));
    }

    public function byCourse(Request $request, $courseId)
    {
        $user = $request->user('sanctum') ?? $request->user();
        $course = Course::findOrFail($courseId);
        $manager = $user && $this->access->canManageQuiz(
            $user,
            Quiz::make(['course_id' => $course->id]),
        );
        if (! $manager) {
            $manager = $this->access->canManageCourse($user, $course);
        }
        $query = Quiz::with(['lesson:id,title', 'course:id,language_code,instructor_id'])
            ->where('course_id', $courseId)
            ->orderBy('created_at', 'desc');
        if (! $manager) {
            if (! $user || ! $this->access->isEnrolled($user, $course) || ! $course->isPublished()) {
                return $this->errorResponse(api_message('course_not_found'), 404);
            }
            $query->published();
        }
        $quizzes = $query->get();
        $this->translationApi->presentQuizzes($quizzes, $request, $user === null);
        $this->translationApi->presentNestedLoaded($quizzes, $request, $user === null);

        return $this->successResponse(QuizResource::payload($quizzes), api_message('course_quizzes_retrieved_successfully'));
    }

    public function byLesson(Request $request, $lessonId)
    {
        $user = $request->user('sanctum') ?? $request->user();
        $lesson = \App\Models\Lesson::with('course')->findOrFail($lessonId);
        $manager = $this->access->canManageCourse($user, $lesson->course);
        if (! $manager && ! $this->access->canReadLesson($user, $lesson)) {
            return $this->errorResponse(api_message('lesson_not_found'), 404);
        }
        $query = Quiz::with(['course:id,language_code,instructor_id'])
            ->where('lesson_id', $lessonId)
            ->orderBy('created_at', 'desc');
        if (! $manager) {
            $query->published();
        }
        $quizzes = $query->get();
        $this->translationApi->presentQuizzes($quizzes, $request, $user === null);
        $this->translationApi->presentNestedLoaded($quizzes, $request, $user === null);

        return $this->successResponse(QuizResource::payload($quizzes), api_message('lesson_quizzes_retrieved_successfully'));
    }

    public function forcePublish(Quiz $quiz)
    {
        $quiz->update(['status' => 'published', 'published_at' => now()]);

        return $this->successResponse(QuizResource::payload($quiz), api_message('quiz_force_published_successfully'));
    }
}
