<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetValidationLocale;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Services\QuizGradingService;
use App\Support\NestedTranslations;
use App\Support\Pagination;
use App\Support\TranslationApiHelper;
use App\Services\TranslationWriteService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizController extends Controller
{
    use ApiResponse;

    public function __construct(private QuizGradingService $gradingService)
    {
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
            $year = app(\App\Services\AcademicYearService::class)->current();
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

        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');

        if (in_array($sortBy, ['title', 'created_at', 'published_at'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $quizzes = $query->paginate(Pagination::perPage($request));
        $forPublic = ! \App\Support\RoleHelper::isAdmin($user) && ! \App\Support\RoleHelper::isTeacher($user);
        TranslationApiHelper::presentQuizzes($quizzes, $request, $forPublic);
        TranslationApiHelper::presentNestedLoaded($quizzes, $request, $forPublic);

        return $this->successResponse($quizzes, api_message('quizzes_retrieved_successfully'));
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
        if (! $this->gradingService->userCanManageQuiz(new Quiz(['course_id' => $courseModel?->id, 'lesson_id' => $validated['lesson_id'] ?? null]), (int) $request->user()->id)
            && ! app(\App\Services\LessonAccessService::class)->canManageCourse($request->user(), $courseModel)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        DB::beginTransaction();
        try {
            $validated['title'] = NestedTranslations::defaultText($translations, 'title');
            $quiz = Quiz::create($validated);
            app(TranslationWriteService::class)->syncQuiz($quiz, $translations);
            $quiz->load(['course:id,title', 'lesson:id,title']);

            DB::commit();

            return $this->successResponse($quiz, api_message('quiz_created_successfully'), 201);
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
    public function show(Request $request, Quiz $quiz)
    {
        $user = $request->user('sanctum') ?? auth()->user();
        $isManager = $user && $this->gradingService->userCanManageQuiz($quiz, $user->id);

        if (! $isManager && ! $this->gradingService->userCanAccessQuiz($quiz, $user?->id)) {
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

        $quiz = TranslationApiHelper::presentQuizModel($quiz, $request, $isManager, ! $isManager);

        if (! $isManager) {
            $quizData = $quiz->toArray();
            if (isset($quizData['questions'])) {
                foreach ($quizData['questions'] as &$question) {
                    if (isset($question['options'])) {
                        foreach ($question['options'] as &$option) {
                            unset($option['is_correct']);
                        }
                    }
                }
            }

            return $this->successResponse($quizData, api_message('quiz_retrieved_successfully'));
        }

        return $this->successResponse($quiz, api_message('quiz_retrieved_successfully'));
    }

    /**
     * Update the specified quiz.
     */
    public function update(\App\Http\Requests\UpdateQuizRequest $request, Quiz $quiz)
    {
        $validated = $request->validated();

        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        $translations = NestedTranslations::pull($validated);

        DB::beginTransaction();
        try {
            if (isset($validated['status']) && $validated['status'] === 'published' && ! $quiz->published_at) {
                $validated['published_at'] = now();
            }

            $quiz->update($validated);
            app(TranslationWriteService::class)->syncQuiz($quiz, $translations);
            $quiz->load(['course:id,title', 'lesson:id,title']);

            DB::commit();

            return $this->successResponse($quiz, api_message('quiz_updated_successfully'));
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
    public function destroy(Request $request, Quiz $quiz)
    {
        if ($request->user()->cannot('delete', $quiz)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        DB::beginTransaction();
        try {
            $quiz->delete();
            DB::commit();

            return $this->successResponse(null, api_message('quiz_deleted_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();

            report($e);
            return $this->errorResponse(api_message('failed_to_delete_quiz'), 500);
        }
    }

    /**
     * Student-safe questions for taking a quiz.
     */
    public function take(Quiz $quiz)
    {
        $user = request()->user('sanctum') ?? auth()->user();

        if (! $this->gradingService->userCanAccessQuiz($quiz, $user?->id)) {
            return $this->errorResponse(api_message('access_denied_to_this_quiz'), 403);
        }

        if ($quiz->status !== 'published') {
            return $this->errorResponse(api_message('quiz_is_not_published'), 403);
        }

        if (! $quiz->is_available) {
            return $this->errorResponse(api_message('quiz_is_not_available'), 403);
        }

        $questions = $quiz->getQuestionsForAttempt();
        $quiz->loadMissing(['course:id,language_code']);
        $questions = TranslationApiHelper::presentQuizQuestions(
            $questions,
            $quiz->course?->language_code,
            false,
            true,
        );

        return $this->successResponse(
            $this->gradingService->sanitizeQuestionsForStudent($questions), api_message('quiz_questions_retrieved_successfully')
        );
    }

    /**
     * Get quiz questions (student-safe unless manager).
     */
    public function questions(Request $request, Quiz $quiz)
    {
        $user = $request->user('sanctum') ?? auth()->user();
        $isManager = $user && $this->gradingService->userCanManageQuiz($quiz, $user->id);
        if (! $isManager && ! $quiz->isPublished()) {
            return $this->errorResponse(api_message('quiz_not_found'), 404);
        }

        if (! $isManager && ! $this->gradingService->userCanAccessQuiz($quiz, $user?->id)) {
            return $this->errorResponse(api_message('access_denied_to_this_quiz'), 403);
        }

        $questions = $quiz->getQuestionsForAttempt();
        $quiz->loadMissing(['course:id,language_code,instructor_id']);
        $questions = TranslationApiHelper::presentQuizQuestions(
            $questions,
            $quiz->course?->language_code,
            $isManager,
            ! $isManager,
        );

        if ($isManager) {
            return $this->successResponse($questions, api_message('quiz_questions_retrieved_successfully'));
        }

        return $this->successResponse(
            $this->gradingService->sanitizeQuestionsForStudent($questions), api_message('quiz_questions_retrieved_successfully')
        );
    }

    /**
     * Start a quiz attempt.
     */
    public function start(Request $request, Quiz $quiz)
    {
        if (! $quiz->isPublished()) {
            return $this->errorResponse(api_message('quiz_not_found'), 404);
        }

        $userId = $request->user()->id;

        if ($quiz->status !== 'published') {
            return $this->errorResponse(api_message('quiz_is_not_published'), 403);
        }

        if (! $quiz->is_available) {
            return $this->errorResponse(api_message('quiz_is_not_available'), 403);
        }

        if (! $this->gradingService->userCanAccessQuiz($quiz, $userId)) {
            return $this->errorResponse(api_message('access_denied_to_this_quiz'), 403);
        }

        if (! $quiz->canAttempt($userId)) {
            return $this->errorResponse(api_message('user_cannot_attempt_this_quiz'), 403);
        }

        $existing = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('user_id', $userId)
            ->where('status', 'in_progress')
            ->first();

        if ($existing) {
            return $this->successResponse($existing, api_message('resuming_existing_quiz_attempt'));
        }

        DB::beginTransaction();
        try {
            $attemptNumber = ($quiz->attempts()->where('user_id', $userId)->max('attempt_number') ?? 0) + 1;

            $attempt = QuizAttempt::create([
                'user_id' => $userId,
                'quiz_id' => $quiz->id,
                'attempt_number' => $attemptNumber,
                'status' => 'in_progress',
                'started_at' => now(),
            ]);

            $attempt->start();

            DB::commit();

            return $this->successResponse($attempt, api_message('quiz_attempt_started_successfully'), 201);
        } catch (\Exception $e) {
            DB::rollBack();

            report($e);
            return $this->errorResponse(api_message('failed_to_start_quiz_attempt'), 500);
        }
    }

    /**
     * Submit quiz answers.
     */
    public function submit(Request $request, Quiz $quiz)
    {
        $validated = $request->validate([
            'attempt_id' => 'required|exists:quiz_attempts,id',
            'answers' => 'required|array',
            'answers.*' => 'nullable',
            'time_taken_seconds' => 'nullable|integer|min:0',
        ]);

        $userId = $request->user()->id;
        $attempt = QuizAttempt::where('id', $validated['attempt_id'])
            ->where('user_id', $userId)
            ->where('quiz_id', $quiz->id)
            ->first();

        if (! $attempt) {
            return $this->errorResponse(api_message('quiz_attempt_not_found'), 404);
        }

        if ($attempt->status !== 'in_progress') {
            return $this->errorResponse(api_message('quiz_attempt_is_not_in_progress'), 400);
        }

        if (! $quiz->is_available) {
            return $this->errorResponse(api_message('quiz_is_no_longer_available'), 403);
        }

        if ($quiz->time_limit_minutes && $attempt->started_at) {
            $elapsed = $attempt->started_at->diffInMinutes(now());
            if ($elapsed > $quiz->time_limit_minutes) {
                $attempt->timeout();

                return $this->errorResponse(api_message('time_limit_exceeded'), 408);
            }
        }

        $quizQuestionIds = $quiz->questions()->pluck('id')->toArray();
        $invalidQuestions = array_diff(array_keys($validated['answers']), $quizQuestionIds);
        if (! empty($invalidQuestions)) {
            return $this->errorResponse(api_message('invalid_question_ids_provided'), 422);
        }

        DB::beginTransaction();
        try {
            $quiz->load('questions.options');
            $gradeData = $this->gradingService->gradeAttempt($quiz, $validated['answers']);

            if (isset($validated['time_taken_seconds'])) {
                $gradeData['time_taken_seconds'] = $validated['time_taken_seconds'];
            }

            $attempt = $this->gradingService->completeAttempt($attempt, $validated['answers'], $gradeData);

            if (isset($validated['time_taken_seconds'])) {
                $attempt->update(['time_taken_seconds' => $validated['time_taken_seconds']]);
            }

            DB::commit();

            return $this->successResponse([
                'attempt' => $attempt,
                'score_data' => [
                    'earned_points' => $gradeData['earned_points'],
                    'total_points' => $gradeData['total_points'],
                    'percentage' => $gradeData['percentage'],
                    'passed' => $gradeData['passed'],
                ],
                'results' => $gradeData['results'],
            ], api_message('quiz_submitted_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();

            report($e);
            return $this->errorResponse(api_message('failed_to_submit_quiz'), 500);
        }
    }

    /**
     * Autosave in-progress answers.
     */
    public function autosave(Request $request, Quiz $quiz, QuizAttempt $attempt)
    {
        if ((int) $attempt->quiz_id !== (int) $quiz->id || (int) $attempt->user_id !== (int) auth()->id()) {
            return $this->errorResponse(api_message('quiz_attempt_not_found'), 404);
        }

        if ($attempt->status !== 'in_progress') {
            return $this->errorResponse(api_message('quiz_attempt_is_not_in_progress'), 400);
        }

        $validated = $request->validate([
            'answers' => 'required|array',
        ]);

        $attempt->update(['answers' => $validated['answers']]);

        return $this->successResponse($attempt, api_message('answers_saved_successfully'));
    }

    /**
     * Abandon an in-progress attempt.
     */
    public function abandon(Quiz $quiz, QuizAttempt $attempt)
    {
        if ((int) $attempt->quiz_id !== (int) $quiz->id || (int) $attempt->user_id !== (int) auth()->id()) {
            return $this->errorResponse(api_message('quiz_attempt_not_found'), 404);
        }

        if ($attempt->status !== 'in_progress') {
            return $this->errorResponse(api_message('quiz_attempt_is_not_in_progress'), 400);
        }

        $attempt->abandon();

        return $this->successResponse($attempt, api_message('quiz_attempt_abandoned'));
    }

    /**
     * Get quiz attempts for a user.
     */
    public function attempts(Request $request, Quiz $quiz)
    {
        $attempts = $quiz->getUserAttempts($request->user()->id);

        return $this->successResponse($attempts, api_message('quiz_attempts_retrieved_successfully'));
    }

    /**
     * Get quiz results for a user.
     */
    public function results(Request $request, Quiz $quiz)
    {
        $userId = $request->user()->id;
        $attemptId = $request->get('attempt_id');
        $attempt = $attemptId
            ? QuizAttempt::where('id', $attemptId)->where('user_id', $userId)->where('quiz_id', $quiz->id)->first()
            : $quiz->getAttemptForUser($userId);

        if (! $attempt) {
            return $this->errorResponse(api_message('no_quiz_attempt_found'), 404);
        }

        if (! $attempt->canReview()) {
            return $this->errorResponse(api_message('quiz_results_are_not_available_for_review'), 403);
        }

        $detailedResults = $attempt->getDetailedResults();

        if (! $quiz->show_correct_answers) {
            $detailedResults = collect($detailedResults)->map(function ($result) {
                unset($result['result']['is_correct'], $result['is_correct']);

                return $result;
            })->all();
        }

        if (! $quiz->show_explanations) {
            $detailedResults = collect($detailedResults)->map(function ($result) {
                unset($result['explanation']);

                return $result;
            })->all();
        }

        $quizPayload = $quiz->show_correct_answers
            ? $quiz->load('questions.options')
            : $quiz->load(['questions' => fn ($query) => $query->select('id', 'quiz_id', 'question', 'type', 'points', 'order_index')]);

        return $this->successResponse([
            'quiz' => $quizPayload,
            'attempt' => $attempt,
            'detailed_results' => $detailedResults,
            'result' => [
                'score' => $attempt->score,
                'percentage' => $attempt->percentage,
                'passed' => $attempt->percentage >= $quiz->passing_score,
                'correct_answers' => $attempt->correct_answers,
                'total_questions' => $attempt->total_questions,
            ],
        ], api_message('quiz_results_retrieved_successfully'));
    }

    /**
     * Essay grading queue for a quiz.
     */
    public function gradeQueue(Request $request, Quiz $quiz)
    {
        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        $attempts = $quiz->attempts()
            ->where('status', 'completed')
            ->with(['user:id,name,email', 'quiz.questions'])
            ->get()
            ->filter(function ($attempt) {
                $results = $attempt->results ?? [];

                return collect($results)->contains(fn ($r) => ($r['needs_review'] ?? false) && ($r['points_earned'] ?? 0) == 0);
            })
            ->values();

        return $this->successResponse($attempts, api_message('essay_grading_queue_retrieved'));
    }

    public function essayQueue(Request $request)
    {
        $filters = $request->validate([
            'status' => 'nullable|in:ungraded,graded',
            'search' => 'nullable|string|max:100',
            'quiz_id' => 'nullable|integer',
        ]);

        $query = $this->gradingService->essayAttempts($request->user())->with([
            'user:id,name,email',
            'quiz:id,title,course_id,lesson_id',
            'quiz.course:id,title',
            'quiz.lesson:id,course_id',
            'quiz.lesson.course:id,title',
            'quiz.questions' => fn ($q) => $q->where('type', 'essay')->select('id', 'quiz_id', 'question', 'type', 'points', 'order_index'),
        ]);

        if (! empty($filters['status'])) {
            $this->gradingService->whereNeedsReview($query, $filters['status'] === 'ungraded');
        }
        if (! empty($filters['quiz_id'])) {
            $query->where('quiz_id', $filters['quiz_id']);
        }
        if ($like = Pagination::like($filters['search'] ?? null)) {
            $query->where(fn ($q) => $q
                ->whereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like))
                ->orWhereHas('quiz', fn ($quiz) => $quiz->where('title', 'like', $like)));
        }

        Pagination::sort($query, $request, ['completed_at', 'created_at'], 'completed_at', 'asc');

        return $this->successResponse($query->paginate(Pagination::perPage($request)), api_message('essay_grading_queue_retrieved'));
    }

    /**
     * Manually grade an essay question on an attempt.
     */
    public function gradeEssay(Request $request, QuizAttempt $attempt)
    {
        $validated = $request->validate([
            'question_id' => 'required|exists:quiz_questions,id',
            'points_earned' => 'required|numeric|min:0',
            'feedback' => 'nullable|string|max:2000',
        ]);

        $question = QuizQuestion::findOrFail($validated['question_id']);
        if ((int) $question->quiz_id !== (int) $attempt->quiz_id) {
            return $this->errorResponse(api_message('question_does_not_belong_to_this_attempt'), 422);
        }

        if (! $this->gradingService->userCanManageQuiz($attempt->quiz, (int) $request->user()->id)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_grade_quizzes_on_your_own_courses'), 403);
        }

        if ($question->type !== 'essay' || $validated['points_earned'] > (float) $question->points) {
            throw ValidationException::withMessages([
                'points_earned' => SetValidationLocale::message('essay_points_invalid', ['max' => (float) $question->points]),
            ]);
        }

        $results = $attempt->results ?? [];
        $results[$question->id] = array_merge($results[$question->id] ?? [], [
            'points_earned' => $validated['points_earned'],
            'max_points' => $question->points,
            'feedback' => $validated['feedback'] ?? null,
            'needs_review' => false,
            'is_correct' => $validated['points_earned'] >= $question->points,
        ]);

        $attempt->update(['results' => $results]);

        // Recalculate totals
        $quiz = $attempt->quiz()->with('questions')->first();
        $earned = collect($results)->sum('points_earned');
        $total = $quiz->questions->sum('points');
        $percentage = $total > 0 ? round(($earned / $total) * 100, 2) : 0;

        $attempt->update([
            'score' => $earned,
            'percentage' => $percentage,
            'correct_answers' => collect($results)->filter(fn ($r) => ($r['points_earned'] ?? 0) >= ($r['max_points'] ?? 0))->count(),
        ]);

        return $this->successResponse($attempt->fresh(), api_message('essay_graded_successfully'));
    }

    /**
     * Get quiz statistics.
     */
    public function stats(Request $request, Quiz $quiz)
    {
        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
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
        $manager = $user && $this->gradingService->userCanManageQuiz(
            Quiz::make(['course_id' => $course->id]),
            (int) $user->id
        );
        if (! $manager) {
            $manager = app(\App\Services\LessonAccessService::class)->canManageCourse($user, $course);
        }
        $query = Quiz::with(['lesson:id,title', 'course:id,language_code,instructor_id'])
            ->where('course_id', $courseId)
            ->orderBy('created_at', 'desc');
        if (! $manager) {
            if (! $user || ! app(\App\Services\LessonAccessService::class)->isEnrolled($user, $course) || ! $course->isPublished()) {
                return $this->errorResponse(api_message('course_not_found'), 404);
            }
            $query->published();
        }
        $quizzes = $query->get();
        TranslationApiHelper::presentQuizzes($quizzes, $request, $user === null);
        TranslationApiHelper::presentNestedLoaded($quizzes, $request, $user === null);

        return $this->successResponse($quizzes, api_message('course_quizzes_retrieved_successfully'));
    }

    public function byLesson(Request $request, $lessonId)
    {
        $user = $request->user('sanctum') ?? $request->user();
        $lesson = \App\Models\Lesson::with('course')->findOrFail($lessonId);
        $manager = app(\App\Services\LessonAccessService::class)->canManageCourse($user, $lesson->course);
        if (! $manager && ! app(\App\Services\LessonAccessService::class)->canReadLesson($user, $lesson)) {
            return $this->errorResponse(api_message('lesson_not_found'), 404);
        }
        $query = Quiz::with(['course:id,language_code,instructor_id'])
            ->where('lesson_id', $lessonId)
            ->orderBy('created_at', 'desc');
        if (! $manager) {
            $query->published();
        }
        $quizzes = $query->get();
        TranslationApiHelper::presentQuizzes($quizzes, $request, $user === null);
        TranslationApiHelper::presentNestedLoaded($quizzes, $request, $user === null);

        return $this->successResponse($quizzes, api_message('lesson_quizzes_retrieved_successfully'));
    }

    public function forcePublish(Quiz $quiz)
    {
        $quiz->update(['status' => 'published', 'published_at' => now()]);

        return $this->successResponse($quiz, api_message('quiz_force_published_successfully'));
    }

    public function resetAttempts(Request $request, Quiz $quiz)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'reset_all' => 'boolean',
        ]);

        if ($validated['reset_all'] ?? false) {
            $deletedCount = $quiz->attempts()->delete();
        } elseif (isset($validated['user_id'])) {
            $deletedCount = $quiz->attempts()->where('user_id', $validated['user_id'])->delete();
        } else {
            return $this->errorResponse(api_message('either_user_id_or_reset_all_must_be_provided'), 422);
        }

        return $this->successResponse(['deleted_count' => $deletedCount, 'quiz_id' => $quiz->id], api_message('quiz_attempts_reset_successfully'));
    }

    public function getAllAttempts(Quiz $quiz)
    {
        $attempts = $quiz->attempts()->with(['user:id,name,email'])->orderBy('started_at', 'desc')->paginate(Pagination::perPage(request()));

        return $this->successResponse($attempts, api_message('all_quiz_attempts_retrieved_successfully'));
    }

    /**
     * Store a new question for a quiz.
     */
    public function storeQuestion(Request $request, Quiz $quiz)
    {
        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        $validated = $this->validateQuestionPayload($request);
        $translations = NestedTranslations::pull($validated);

        $validated['question'] = NestedTranslations::defaultText($translations, 'question');
        $question = $quiz->questions()->create($validated);
        app(TranslationWriteService::class)->syncQuizQuestion($question, $translations);

        if ($request->has('options') && is_array($request->options)) {
            foreach ($request->options as $index => $optionData) {
                $optionTranslations = is_array($optionData['translations'] ?? null) ? $optionData['translations'] : null;
                $option = $question->options()->create([
                    'option_text' => NestedTranslations::defaultText($optionTranslations, 'option_text'),
                    'is_correct' => $optionData['is_correct'] ?? false,
                    'order_index' => $optionData['order_index'] ?? ($index + 1),
                    'explanation' => NestedTranslations::defaultText($optionTranslations, 'explanation') ?: null,
                ]);
                app(TranslationWriteService::class)->syncQuizOption($option, $optionTranslations);
            }
        }

        return $this->successResponse($question->load('options'), api_message('question_created_successfully'), 201);
    }

    /**
     * Update a quiz question.
     */
    public function updateQuestion(Request $request, QuizQuestion $question)
    {
        $question->loadMissing('quiz');
        if (! $this->gradingService->userCanManageQuiz($question->quiz, (int) $request->user()->id)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        $validated = $this->validateQuestionPayload($request, false);
        $translations = NestedTranslations::pull($validated);
        $question->update($validated);
        app(TranslationWriteService::class)->syncQuizQuestion($question, $translations);

        if ($request->has('options') && is_array($request->options)) {
            $question->options()->delete();
            foreach ($request->options as $index => $optionData) {
                $optionTranslations = is_array($optionData['translations'] ?? null) ? $optionData['translations'] : null;
                $option = $question->options()->create([
                    'option_text' => NestedTranslations::defaultText($optionTranslations, 'option_text'),
                    'is_correct' => $optionData['is_correct'] ?? false,
                    'order_index' => $optionData['order_index'] ?? ($index + 1),
                    'explanation' => NestedTranslations::defaultText($optionTranslations, 'explanation') ?: null,
                ]);
                app(TranslationWriteService::class)->syncQuizOption($option, $optionTranslations);
            }
        }

        return $this->successResponse($question->fresh()->load('options'), api_message('question_updated_successfully'));
    }

    /**
     * Delete a quiz question.
     */
    public function destroyQuestion(QuizQuestion $question)
    {
        $question->loadMissing('quiz');
        if (! $this->gradingService->userCanManageQuiz($question->quiz, (int) request()->user()->id)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        $question->options()->delete();
        $question->delete();

        return $this->successResponse(null, api_message('question_deleted_successfully'));
    }

    /**
     * Reorder quiz questions.
     */
    public function reorderQuestions(Request $request, Quiz $quiz)
    {
        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        $validated = $request->validate([
            'order' => 'required|array',
            'order.*' => 'integer|exists:quiz_questions,id',
        ]);

        foreach ($validated['order'] as $index => $questionId) {
            QuizQuestion::where('id', $questionId)->where('quiz_id', $quiz->id)->update(['order_index' => $index + 1]);
        }

        return $this->successResponse($quiz->questions()->with('options')->orderBy('order_index')->get(), api_message('questions_reordered'));
    }

    public function storeOption(Request $request, $questionId)
    {
        $validated = $request->validate(array_merge([
            'option_text' => 'prohibited',
            'option_text_ar' => 'prohibited',
            'option_text_en' => 'prohibited',
            'is_correct' => 'required|boolean',
            'order_index' => 'required|integer|min:1',
            'explanation' => 'prohibited',
            'explanation_ar' => 'prohibited',
            'explanation_en' => 'prohibited',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['option_text', 'explanation'], 500, true, ['option_text'])));

        $question = QuizQuestion::findOrFail($questionId);
        $question->loadMissing('quiz');
        if (! $this->gradingService->userCanManageQuiz($question->quiz, (int) $request->user()->id)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }
        $translations = NestedTranslations::pull($validated);
        $option = $question->options()->create([
            'option_text' => NestedTranslations::defaultText($translations, 'option_text'),
            'is_correct' => $validated['is_correct'],
            'order_index' => $validated['order_index'],
            'explanation' => NestedTranslations::defaultText($translations, 'explanation') ?: null,
        ]);
        app(TranslationWriteService::class)->syncQuizOption($option, $translations);

        return $this->successResponse($option, api_message('option_created_successfully'), 201);
    }

    public function updateOption(Request $request, $optionId)
    {
        $validated = $request->validate(array_merge([
            'option_text' => 'prohibited',
            'option_text_ar' => 'prohibited',
            'option_text_en' => 'prohibited',
            'is_correct' => 'required|boolean',
            'order_index' => 'required|integer|min:1',
            'explanation' => 'prohibited',
            'explanation_ar' => 'prohibited',
            'explanation_en' => 'prohibited',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['option_text', 'explanation'], 500)));

        $option = QuizOption::findOrFail($optionId);
        $option->loadMissing('question.quiz');
        if (! $this->gradingService->userCanManageQuiz($option->question->quiz, (int) $request->user()->id)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }
        $translations = NestedTranslations::pull($validated);
        $option->update([
            'is_correct' => $validated['is_correct'],
            'order_index' => $validated['order_index'],
        ]);
        app(TranslationWriteService::class)->syncQuizOption($option, $translations);

        return $this->successResponse($option, api_message('option_updated_successfully'));
    }

    public function destroyOption($optionId)
    {
        $option = QuizOption::findOrFail($optionId);
        $option->loadMissing('question.quiz');
        if (! $this->gradingService->userCanManageQuiz($option->question->quiz, (int) request()->user()->id)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }
        $option->delete();

        return $this->successResponse(null, api_message('option_deleted_successfully'));
    }

    /**
     * Export completed attempts as CSV (admin/teacher).
     */
    public function exportAttempts(Request $request, Quiz $quiz)
    {
        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        $attempts = $quiz->attempts()
            ->with('user:id,name,email')
            ->where('status', 'completed')
            ->orderBy('completed_at', 'desc')
            ->get();

        $rows = ["Attempt ID,User Name,Email,Score,Percentage,Passed,Attempt #,Time Taken (s),Started At,Completed At"];
        foreach ($attempts as $attempt) {
            $rows[] = implode(',', [
                $attempt->id,
                '"' . str_replace('"', '""', $attempt->user->name ?? '') . '"',
                $attempt->user->email ?? '',
                $attempt->score ?? 0,
                $attempt->percentage ?? 0,
                ($attempt->percentage ?? 0) >= $quiz->passing_score ? 'yes' : 'no',
                $attempt->attempt_number ?? 1,
                $attempt->time_taken_seconds ?? 0,
                $attempt->started_at?->toDateTimeString() ?? '',
                $attempt->completed_at?->toDateTimeString() ?? '',
            ]);
        }

        $csv = implode("\n", $rows);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="quiz-' . $quiz->id . '-attempts.csv"',
        ]);
    }

    private function ensureLessonQuizPublished(Quiz $quiz): void
    {
        if ($quiz->status !== 'draft' || ! $quiz->lesson_id) {
            return;
        }

        $quiz->loadMissing('lesson:id,is_published');
        if ($quiz->lesson && $quiz->lesson->is_published) {
            $quiz->update([
                'status' => 'published',
                'published_at' => $quiz->published_at ?? now(),
            ]);
            $quiz->refresh();
        }
    }

    private function validateQuestionPayload(Request $request, bool $requireAll = true): array
    {
        $rules = [
            'question' => 'prohibited',
            'question_ar' => 'prohibited',
            'question_en' => 'prohibited',
            'type' => ($requireAll ? 'required' : 'sometimes') . '|in:multiple_choice,true_false,fill_blank,essay,matching,ordering,drag_drop',
            'points' => ($requireAll ? 'required' : 'sometimes') . '|numeric|min:0|max:1000',
            'explanation' => 'prohibited',
            'explanation_ar' => 'prohibited',
            'explanation_en' => 'prohibited',
            'order_index' => ($requireAll ? 'required' : 'sometimes') . '|integer|min:1',
            'settings' => 'nullable|array',
            'media' => 'nullable|array',
            'is_required' => 'boolean',
        ];

        return $request->validate(array_merge(
            $rules,
            app(TranslationWriteService::class)->nestedTranslationRules(['question', 'explanation'], 2000, $requireAll, ['question']),
        ));
    }
}
