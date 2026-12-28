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
            'course:id,title,title_ar,title_en,instructor_id,language_code',
            'lesson:id,title,title_ar,title_en',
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
            $query->published()->where(function ($visible) use ($user) {
                $visible->whereHas('course.enrollments', function ($enrollment) use ($user) {
                    $enrollment->where('user_id', $user->id)->where('status', 'active');
                })->orWhereHas('lesson.course.enrollments', function ($enrollment) use ($user) {
                    $enrollment->where('user_id', $user->id)->where('status', 'active');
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
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('title_ar', 'like', "%{$search}%")
                    ->orWhere('title_en', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');

        if (in_array($sortBy, ['title', 'created_at', 'published_at'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $quizzes = $query->paginate(Pagination::perPage($request));
        $forPublic = ! \App\Support\RoleHelper::isAdmin($user) && ! \App\Support\RoleHelper::isTeacher($user);
        TranslationApiHelper::presentQuizzes($quizzes, $request, $forPublic);

        return $this->successResponse($quizzes, 'Quizzes retrieved successfully');
    }

    /**
     * Store a newly created quiz.
     */
    public function store(Request $request, ?Course $course = null)
    {
        $validated = $request->validate(array_merge([
            'title' => 'required|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'course_id' => 'nullable|exists:courses,id',
            'lesson_id' => 'nullable|exists:lessons,id',
            'type' => 'required|in:lesson,course,final_exam,practice,graded,survey,assessment',
            'time_limit_minutes' => 'nullable|integer|min:0',
            'max_attempts' => 'nullable|integer|min:-1',
            'passing_score' => 'nullable|numeric|min:0|max:100',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'show_correct_answers' => 'boolean',
            'show_explanations' => 'boolean',
            'allow_review' => 'boolean',
            'settings' => 'nullable|array',
            'available_from' => 'nullable|date',
            'available_until' => 'nullable|date|after:available_from',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['title', 'description'], 65535)));

        if ($course) {
            $validated['course_id'] = $course->id;
        }

        if (empty($validated['course_id']) && empty($validated['lesson_id'])) {
            return $this->errorResponse('Either course_id or lesson_id must be provided', 400);
        }

        $translations = NestedTranslations::pull($validated);

        $courseModel = ! empty($validated['course_id'])
            ? Course::find($validated['course_id'])
            : \App\Models\Lesson::find($validated['lesson_id'])?->course;
        if (! $this->gradingService->userCanManageQuiz(new Quiz(['course_id' => $courseModel?->id, 'lesson_id' => $validated['lesson_id'] ?? null]), (int) $request->user()->id)
            && ! app(\App\Services\LessonAccessService::class)->canManageCourse($request->user(), $courseModel)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        DB::beginTransaction();
        try {
            $quiz = Quiz::create($validated);
            app(TranslationWriteService::class)->syncQuiz($quiz, $validated, $translations);
            $quiz->load(['course:id,title,title_ar,title_en', 'lesson:id,title,title_ar,title_en']);

            DB::commit();

            return $this->successResponse($quiz, 'Quiz created successfully', 201);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->errorResponse('Failed to create quiz: ' . $e->getMessage(), 500);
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
            return $this->errorResponse('User does not have access to this quiz', 403);
        }

        $quiz->load([
            'course:id,title,title_ar,title_en,language_code,instructor_id',
            'lesson:id,title,title_ar,title_en',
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

            return $this->successResponse($quizData, 'Quiz retrieved successfully');
        }

        return $this->successResponse($quiz, 'Quiz retrieved successfully');
    }

    /**
     * Update the specified quiz.
     */
    public function update(Request $request, Quiz $quiz)
    {
        $validated = $request->validate(array_merge([
            'title' => 'sometimes|required|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'type' => 'sometimes|required|in:lesson,course,final_exam,practice,graded,survey,assessment',
            'time_limit_minutes' => 'nullable|integer|min:0',
            'max_attempts' => 'nullable|integer|min:-1',
            'passing_score' => 'nullable|numeric|min:0|max:100',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'show_correct_answers' => 'boolean',
            'show_explanations' => 'boolean',
            'allow_review' => 'boolean',
            'status' => 'sometimes|required|in:draft,published,archived',
            'settings' => 'nullable|array',
            'available_from' => 'nullable|date',
            'available_until' => 'nullable|date|after:available_from',
            'lesson_id' => 'nullable|exists:lessons,id',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['title', 'description'], 65535)));

        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        $translations = NestedTranslations::pull($validated);

        DB::beginTransaction();
        try {
            if (isset($validated['status']) && $validated['status'] === 'published' && ! $quiz->published_at) {
                $validated['published_at'] = now();
            }

            $quiz->update($validated);
            app(TranslationWriteService::class)->syncQuiz($quiz, $validated, $translations);
            $quiz->load(['course:id,title,title_ar,title_en', 'lesson:id,title,title_ar,title_en']);

            DB::commit();

            return $this->successResponse($quiz, 'Quiz updated successfully');
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->errorResponse('Failed to update quiz: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified quiz.
     */
    public function destroy(Request $request, Quiz $quiz)
    {
        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        DB::beginTransaction();
        try {
            $quiz->delete();
            DB::commit();

            return $this->successResponse(null, 'Quiz deleted successfully');
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->errorResponse('Failed to delete quiz: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Student-safe questions for taking a quiz.
     */
    public function take(Quiz $quiz)
    {
        $user = request()->user('sanctum') ?? auth()->user();

        if (! $this->gradingService->userCanAccessQuiz($quiz, $user?->id)) {
            return $this->errorResponse('Access denied to this quiz', 403);
        }

        if ($quiz->status !== 'published') {
            return $this->errorResponse('Quiz is not published', 403);
        }

        if (! $quiz->is_available) {
            return $this->errorResponse('Quiz is not available', 403);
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
            $this->gradingService->sanitizeQuestionsForStudent($questions),
            'Quiz questions retrieved successfully'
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
            return $this->errorResponse('Quiz not found', 404);
        }

        if (! $isManager && ! $this->gradingService->userCanAccessQuiz($quiz, $user?->id)) {
            return $this->errorResponse('Access denied to this quiz', 403);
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
            return $this->successResponse($questions, 'Quiz questions retrieved successfully');
        }

        return $this->successResponse(
            $this->gradingService->sanitizeQuestionsForStudent($questions),
            'Quiz questions retrieved successfully'
        );
    }

    /**
     * Start a quiz attempt.
     */
    public function start(Request $request, Quiz $quiz)
    {
        if (! $quiz->isPublished()) {
            return $this->errorResponse('Quiz not found', 404);
        }

        $userId = $request->user()->id;

        if ($quiz->status !== 'published') {
            return $this->errorResponse('Quiz is not published', 403);
        }

        if (! $quiz->is_available) {
            return $this->errorResponse('Quiz is not available', 403);
        }

        if (! $this->gradingService->userCanAccessQuiz($quiz, $userId)) {
            return $this->errorResponse('Access denied to this quiz', 403);
        }

        if (! $quiz->canAttempt($userId)) {
            return $this->errorResponse('User cannot attempt this quiz', 403);
        }

        $existing = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('user_id', $userId)
            ->where('status', 'in_progress')
            ->first();

        if ($existing) {
            return $this->successResponse($existing, 'Resuming existing quiz attempt');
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

            return $this->successResponse($attempt, 'Quiz attempt started successfully', 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->errorResponse('Failed to start quiz attempt: ' . $e->getMessage(), 500);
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
            return $this->errorResponse('Quiz attempt not found', 404);
        }

        if ($attempt->status !== 'in_progress') {
            return $this->errorResponse('Quiz attempt is not in progress', 400);
        }

        if (! $quiz->is_available) {
            return $this->errorResponse('Quiz is no longer available', 403);
        }

        if ($quiz->time_limit_minutes && $attempt->started_at) {
            $elapsed = $attempt->started_at->diffInMinutes(now());
            if ($elapsed > $quiz->time_limit_minutes) {
                $attempt->timeout();

                return $this->errorResponse('Time limit exceeded', 408);
            }
        }

        $quizQuestionIds = $quiz->questions()->pluck('id')->toArray();
        $invalidQuestions = array_diff(array_keys($validated['answers']), $quizQuestionIds);
        if (! empty($invalidQuestions)) {
            return $this->errorResponse('Invalid question IDs provided', 422);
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
            ], 'Quiz submitted successfully');
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->errorResponse('Failed to submit quiz: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Autosave in-progress answers.
     */
    public function autosave(Request $request, Quiz $quiz, QuizAttempt $attempt)
    {
        if ((int) $attempt->quiz_id !== (int) $quiz->id || (int) $attempt->user_id !== (int) auth()->id()) {
            return $this->errorResponse('Quiz attempt not found', 404);
        }

        if ($attempt->status !== 'in_progress') {
            return $this->errorResponse('Quiz attempt is not in progress', 400);
        }

        $validated = $request->validate([
            'answers' => 'required|array',
        ]);

        $attempt->update(['answers' => $validated['answers']]);

        return $this->successResponse($attempt, 'Answers saved successfully');
    }

    /**
     * Abandon an in-progress attempt.
     */
    public function abandon(Quiz $quiz, QuizAttempt $attempt)
    {
        if ((int) $attempt->quiz_id !== (int) $quiz->id || (int) $attempt->user_id !== (int) auth()->id()) {
            return $this->errorResponse('Quiz attempt not found', 404);
        }

        if ($attempt->status !== 'in_progress') {
            return $this->errorResponse('Quiz attempt is not in progress', 400);
        }

        $attempt->abandon();

        return $this->successResponse($attempt, 'Quiz attempt abandoned');
    }

    /**
     * Get quiz attempts for a user.
     */
    public function attempts(Request $request, Quiz $quiz)
    {
        $attempts = $quiz->getUserAttempts($request->user()->id);

        return $this->successResponse($attempts, 'Quiz attempts retrieved successfully');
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
            return $this->errorResponse('No quiz attempt found', 404);
        }

        if (! $attempt->canReview()) {
            return $this->errorResponse('Quiz results are not available for review', 403);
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
        ], 'Quiz results retrieved successfully');
    }

    /**
     * Essay grading queue for a quiz.
     */
    public function gradeQueue(Request $request, Quiz $quiz)
    {
        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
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

        return $this->successResponse($attempts, 'Essay grading queue retrieved');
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
            'quiz:id,title,title_ar,title_en,course_id,lesson_id',
            'quiz.course:id,title,title_ar,title_en',
            'quiz.lesson:id,course_id',
            'quiz.lesson.course:id,title,title_ar,title_en',
            'quiz.questions' => fn ($q) => $q->where('type', 'essay')->select('id', 'quiz_id', 'question', 'question_ar', 'question_en', 'type', 'points', 'order_index'),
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
                ->orWhereHas('quiz', fn ($quiz) => $quiz->where('title', 'like', $like)->orWhere('title_ar', 'like', $like)));
        }

        Pagination::sort($query, $request, ['completed_at', 'created_at'], 'completed_at', 'asc');

        return $this->successResponse($query->paginate(Pagination::perPage($request)), 'Essay grading queue retrieved');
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
            return $this->errorResponse('Question does not belong to this attempt', 422);
        }

        if (! $this->gradingService->userCanManageQuiz($attempt->quiz, (int) $request->user()->id)) {
            return $this->errorResponse('Access denied. You can only grade quizzes on your own courses.', 403);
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

        return $this->successResponse($attempt->fresh(), 'Essay graded successfully');
    }

    /**
     * Get quiz statistics.
     */
    public function stats(Request $request, Quiz $quiz)
    {
        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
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

        return $this->successResponse($stats, 'Quiz statistics retrieved successfully');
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
        $query = Quiz::with(['lesson:id,title,title_ar,title_en', 'course:id,language_code,instructor_id'])
            ->where('course_id', $courseId)
            ->orderBy('created_at', 'desc');
        if (! $manager) {
            if (! $user || ! app(\App\Services\LessonAccessService::class)->isEnrolled($user, $course) || ! $course->isPublished()) {
                return $this->errorResponse('Course not found', 404);
            }
            $query->published();
        }
        $quizzes = $query->get();
        TranslationApiHelper::presentQuizzes($quizzes, $request, $user === null);

        return $this->successResponse($quizzes, 'Course quizzes retrieved successfully');
    }

    public function byLesson(Request $request, $lessonId)
    {
        $user = $request->user('sanctum') ?? $request->user();
        $lesson = \App\Models\Lesson::with('course')->findOrFail($lessonId);
        $manager = app(\App\Services\LessonAccessService::class)->canManageCourse($user, $lesson->course);
        if (! $manager && ! app(\App\Services\LessonAccessService::class)->canReadLesson($user, $lesson)) {
            return $this->errorResponse('Lesson not found', 404);
        }
        $query = Quiz::with(['course:id,language_code,instructor_id'])
            ->where('lesson_id', $lessonId)
            ->orderBy('created_at', 'desc');
        if (! $manager) {
            $query->published();
        }
        $quizzes = $query->get();
        TranslationApiHelper::presentQuizzes($quizzes, $request, $user === null);

        return $this->successResponse($quizzes, 'Lesson quizzes retrieved successfully');
    }

    public function forcePublish(Quiz $quiz)
    {
        $quiz->update(['status' => 'published', 'published_at' => now()]);

        return $this->successResponse($quiz, 'Quiz force published successfully');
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
            return $this->errorResponse('Either user_id or reset_all must be provided', 422);
        }

        return $this->successResponse(['deleted_count' => $deletedCount, 'quiz_id' => $quiz->id], 'Quiz attempts reset successfully');
    }

    public function getAllAttempts(Quiz $quiz)
    {
        $attempts = $quiz->attempts()->with(['user:id,name,email'])->orderBy('started_at', 'desc')->paginate(Pagination::perPage(request()));

        return $this->successResponse($attempts, 'All quiz attempts retrieved successfully');
    }

    /**
     * Store a new question for a quiz.
     */
    public function storeQuestion(Request $request, Quiz $quiz)
    {
        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        $validated = $this->validateQuestionPayload($request);
        $translations = NestedTranslations::pull($validated);

        $question = $quiz->questions()->create($validated);
        app(TranslationWriteService::class)->syncQuizQuestion($question, $validated, $translations);

        if ($request->has('options') && is_array($request->options)) {
            foreach ($request->options as $index => $optionData) {
                $question->options()->create([
                    'option_text' => $optionData['option_text'],
                    'option_text_ar' => $optionData['option_text_ar'] ?? null,
                    'option_text_en' => $optionData['option_text_en'] ?? null,
                    'is_correct' => $optionData['is_correct'] ?? false,
                    'order_index' => $optionData['order_index'] ?? ($index + 1),
                    'explanation' => $optionData['explanation'] ?? null,
                ]);
            }
        }

        return $this->successResponse($question->load('options'), 'Question created successfully', 201);
    }

    /**
     * Update a quiz question.
     */
    public function updateQuestion(Request $request, QuizQuestion $question)
    {
        $question->loadMissing('quiz');
        if (! $this->gradingService->userCanManageQuiz($question->quiz, (int) $request->user()->id)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        $validated = $this->validateQuestionPayload($request, false);
        $translations = NestedTranslations::pull($validated);
        $question->update($validated);
        app(TranslationWriteService::class)->syncQuizQuestion($question, $validated, $translations);

        if ($request->has('options') && is_array($request->options)) {
            $question->options()->delete();
            foreach ($request->options as $index => $optionData) {
                $question->options()->create([
                    'option_text' => $optionData['option_text'],
                    'option_text_ar' => $optionData['option_text_ar'] ?? null,
                    'option_text_en' => $optionData['option_text_en'] ?? null,
                    'is_correct' => $optionData['is_correct'] ?? false,
                    'order_index' => $optionData['order_index'] ?? ($index + 1),
                    'explanation' => $optionData['explanation'] ?? null,
                ]);
            }
        }

        return $this->successResponse($question->fresh()->load('options'), 'Question updated successfully');
    }

    /**
     * Delete a quiz question.
     */
    public function destroyQuestion(QuizQuestion $question)
    {
        $question->loadMissing('quiz');
        if (! $this->gradingService->userCanManageQuiz($question->quiz, (int) request()->user()->id)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        $question->options()->delete();
        $question->delete();

        return $this->successResponse(null, 'Question deleted successfully');
    }

    /**
     * Reorder quiz questions.
     */
    public function reorderQuestions(Request $request, Quiz $quiz)
    {
        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }

        $validated = $request->validate([
            'order' => 'required|array',
            'order.*' => 'integer|exists:quiz_questions,id',
        ]);

        foreach ($validated['order'] as $index => $questionId) {
            QuizQuestion::where('id', $questionId)->where('quiz_id', $quiz->id)->update(['order_index' => $index + 1]);
        }

        return $this->successResponse($quiz->questions()->with('options')->orderBy('order_index')->get(), 'Questions reordered');
    }

    public function storeOption(Request $request, $questionId)
    {
        $request->validate([
            'option_text' => 'required|string|max:500',
            'is_correct' => 'required|boolean',
            'order_index' => 'required|integer|min:1',
            'explanation' => 'nullable|string|max:500',
        ]);

        $question = QuizQuestion::findOrFail($questionId);
        $question->loadMissing('quiz');
        if (! $this->gradingService->userCanManageQuiz($question->quiz, (int) $request->user()->id)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }
        $option = $question->options()->create($request->only(['option_text', 'is_correct', 'order_index', 'explanation']));

        return $this->successResponse($option, 'Option created successfully', 201);
    }

    public function updateOption(Request $request, $optionId)
    {
        $request->validate([
            'option_text' => 'required|string|max:500',
            'is_correct' => 'required|boolean',
            'order_index' => 'required|integer|min:1',
            'explanation' => 'nullable|string|max:500',
        ]);

        $option = QuizOption::findOrFail($optionId);
        $option->loadMissing('question.quiz');
        if (! $this->gradingService->userCanManageQuiz($option->question->quiz, (int) $request->user()->id)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }
        $option->update($request->only(['option_text', 'is_correct', 'order_index', 'explanation']));

        return $this->successResponse($option, 'Option updated successfully');
    }

    public function destroyOption($optionId)
    {
        $option = QuizOption::findOrFail($optionId);
        $option->loadMissing('question.quiz');
        if (! $this->gradingService->userCanManageQuiz($option->question->quiz, (int) request()->user()->id)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
        }
        $option->delete();

        return $this->successResponse(null, 'Option deleted successfully');
    }

    /**
     * Export completed attempts as CSV (admin/teacher).
     */
    public function exportAttempts(Request $request, Quiz $quiz)
    {
        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse('Access denied. You can only manage your own courses.', 403);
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
            'question' => ($requireAll ? 'required' : 'sometimes') . '|string|max:2000',
            'question_ar' => 'nullable|string|max:2000',
            'question_en' => 'nullable|string|max:2000',
            'type' => ($requireAll ? 'required' : 'sometimes') . '|in:multiple_choice,true_false,fill_blank,essay,matching,ordering,drag_drop',
            'points' => ($requireAll ? 'required' : 'sometimes') . '|numeric|min:0|max:1000',
            'explanation' => 'nullable|string|max:2000',
            'explanation_ar' => 'nullable|string|max:2000',
            'explanation_en' => 'nullable|string|max:2000',
            'order_index' => ($requireAll ? 'required' : 'sometimes') . '|integer|min:1',
            'settings' => 'nullable|array',
            'media' => 'nullable|array',
            'is_required' => 'boolean',
        ];

        return $request->validate(array_merge(
            $rules,
            app(TranslationWriteService::class)->nestedTranslationRules(['question', 'explanation'], 2000),
        ));
    }
}
