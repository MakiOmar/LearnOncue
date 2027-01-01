<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetValidationLocale;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Services\QuizGradingService;
use App\Support\Pagination;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizAttemptController extends Controller
{
    use ApiResponse;

    public function __construct(private QuizGradingService $gradingService)
    {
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

        try {
            return DB::transaction(function () use ($quiz, $userId) {
                $existing = QuizAttempt::query()
                    ->where('quiz_id', $quiz->id)
                    ->where('user_id', $userId)
                    ->where('status', 'in_progress')
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $timedOut = $quiz->time_limit_minutes
                        && $existing->started_at
                        && $existing->started_at->diffInMinutes(now()) > $quiz->time_limit_minutes;
                    if (! $timedOut) {
                        return $this->successResponse($existing, api_message('resuming_existing_quiz_attempt'));
                    }
                    $existing->timeout();
                }

                if (! $quiz->canAttempt($userId)) {
                    return $this->errorResponse(api_message('user_cannot_attempt_this_quiz'), 403);
                }

                $attemptNumber = ($quiz->attempts()->where('user_id', $userId)->max('attempt_number') ?? 0) + 1;

                $attempt = QuizAttempt::create([
                    'user_id' => $userId,
                    'quiz_id' => $quiz->id,
                    'attempt_number' => $attemptNumber,
                    'status' => 'in_progress',
                    'started_at' => now(),
                ]);

                $attempt->start();

                return $this->successResponse($attempt, api_message('quiz_attempt_started_successfully'), 201);
            });
        } catch (\Exception $e) {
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
}
