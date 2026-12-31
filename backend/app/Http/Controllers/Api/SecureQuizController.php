<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class SecureQuizController extends Controller
{
    use ApiResponse;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->middleware('sanitize.input');
        $this->middleware('rate.limit.quiz')->only(['start', 'submit']);
        $this->middleware('role:admin,instructor')->only(['store', 'update', 'destroy']);
    }

    /**
     * Submit quiz answers with enhanced security.
     */
    public function submit(Request $request, Quiz $quiz)
    {
        $validated = $request->validate([
            'attempt_id' => 'required|exists:quiz_attempts,id',
            'answers' => 'required|array',
            'answers.*' => 'nullable', // Allow null for unanswered questions
        ]);

        $userId = $request->user()->id;
        $attempt = QuizAttempt::where('id', $validated['attempt_id'])
            ->where('user_id', $userId)
            ->where('quiz_id', $quiz->id)
            ->first();

        if (!$attempt) {
            return $this->errorResponse(api_message('quiz_attempt_not_found'), 404);
        }

        if ($attempt->status !== 'in_progress') {
            return $this->errorResponse(api_message('quiz_attempt_is_not_in_progress'), 400);
        }

        // Security check: Verify quiz is still available
        if (!$quiz->is_available) {
            return $this->errorResponse(api_message('quiz_is_no_longer_available'), 403);
        }

        // Security check: Check time limit
        if ($quiz->time_limit_minutes) {
            $timeElapsed = $attempt->started_at->diffInMinutes(now());
            if ($timeElapsed > $quiz->time_limit_minutes) {
                $attempt->timeout();
                return $this->errorResponse(api_message('time_limit_exceeded'), 408);
            }
        }

        // Security check: Validate answers against quiz questions
        $quizQuestions = $quiz->questions()->pluck('id')->toArray();
        $providedAnswers = array_keys($validated['answers']);
        
        // Check for invalid question IDs
        $invalidQuestions = array_diff($providedAnswers, $quizQuestions);
        if (!empty($invalidQuestions)) {
            return $this->errorResponse(api_message('invalid_question_ids_provided'), 422);
        }

        // Security check: Rate limiting for answer submission
        $submissionKey = "quiz_submission_user_{$userId}_attempt_{$attempt->id}";
        if (Cache::has($submissionKey)) {
            return $this->errorResponse(api_message('answer_already_submitted_for_this_attempt'), 409);
        }

        DB::beginTransaction();
        try {
            // Calculate score with validation
            $scoreData = $this->calculateSecureScore($quiz, $validated['answers']);
            
            // Prepare results with sanitization
            $results = [];
            foreach ($quiz->questions as $question) {
                $userAnswer = $validated['answers'][$question->id] ?? null;
                $questionScore = $question->calculateScore($userAnswer);
                
                $results[$question->id] = [
                    'user_answer' => $userAnswer,
                    'is_correct' => $questionScore > 0,
                    'points_earned' => $questionScore,
                    'max_points' => $question->points,
                    'explanation' => $question->display_explanation,
                ];
            }

            $attempt->complete($validated['answers'], $results);

            // Set submission lock to prevent resubmission
            Cache::put($submissionKey, true, 3600); // 1 hour

            DB::commit();
            return $this->successResponse([
                'attempt' => $attempt,
                'score_data' => $scoreData,
                'results' => $results,
            ], api_message('quiz_submitted_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_submit_quiz'), 500);
        }
    }

    /**
     * Start a quiz attempt with enhanced security.
     */
    public function start(Request $request, Quiz $quiz)
    {
        $userId = $request->user()->id;

        // Security check: Verify quiz is available
        if (!$quiz->is_available) {
            return $this->errorResponse(api_message('quiz_is_not_available'), 403);
        }

        // Security check: Check if user can attempt the quiz
        if (!$quiz->canAttempt($userId)) {
            return $this->errorResponse(api_message('user_cannot_attempt_this_quiz'), 403);
        }

        // Security check: Verify user has access to the course/lesson
        if (!$this->hasQuizAccess($quiz, $userId)) {
            return $this->errorResponse(api_message('access_denied_to_this_quiz'), 403);
        }

        // Security check: Prevent multiple simultaneous attempts
        $activeAttemptKey = "active_quiz_attempt_user_{$userId}_quiz_{$quiz->id}";
        if (Cache::has($activeAttemptKey)) {
            return $this->errorResponse(api_message('you_already_have_an_active_attempt_for_this_quiz'), 409);
        }

        DB::beginTransaction();
        try {
            // Get next attempt number
            $attemptNumber = $quiz->attempts()
                ->where('user_id', $userId)
                ->max('attempt_number') + 1;

            $attempt = QuizAttempt::create([
                'user_id' => $userId,
                'quiz_id' => $quiz->id,
                'attempt_number' => $attemptNumber,
                'status' => 'in_progress',
                'started_at' => now(),
            ]);

            $attempt->start();

            // Set active attempt lock
            Cache::put($activeAttemptKey, $attempt->id, $quiz->time_limit_minutes ? $quiz->time_limit_minutes * 60 : 3600);

            DB::commit();
            return $this->successResponse($attempt, api_message('quiz_attempt_started_successfully'), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_start_quiz_attempt'), 500);
        }
    }

    /**
     * Get quiz questions with security measures.
     */
    public function questions(Quiz $quiz)
    {
        $userId = request()->user()->id;

        // Security check: Verify user has access
        if (!$this->hasQuizAccess($quiz, $userId)) {
            return $this->errorResponse(api_message('access_denied_to_this_quiz'), 403);
        }

        // Security check: Only show questions if quiz is available
        if (!$quiz->is_available) {
            return $this->errorResponse(api_message('quiz_is_not_available'), 403);
        }

        // Get questions with proper ordering
        $questions = $quiz->getQuestionsForAttempt();
        
        // Sanitize questions for security (remove sensitive data)
        $sanitizedQuestions = $questions->map(function ($question) {
            return [
                'id' => $question->id,
                'question' => $question->display_question,
                'type' => $question->type,
                'points' => $question->points,
                'order_index' => $question->order_index,
                'media' => $question->media,
                'options' => $question->options->map(function ($option) {
                    return [
                        'id' => $option->id,
                        'option_text' => $option->display_option_text,
                        'order_index' => $option->order_index,
                        'media' => $option->media,
                        // Don't expose is_correct to prevent cheating
                    ];
                }),
            ];
        });

        return $this->successResponse($sanitizedQuestions, api_message('quiz_questions_retrieved_successfully'));
    }

    /**
     * Get quiz results with security checks.
     */
    public function results(Request $request, Quiz $quiz)
    {
        $userId = $request->user()->id;
        $attempt = $quiz->getAttemptForUser($userId);

        if (!$attempt) {
            return $this->errorResponse(api_message('no_quiz_attempt_found'), 404);
        }

        if (!$attempt->canReview()) {
            return $this->errorResponse(api_message('quiz_results_are_not_available_for_review'), 403);
        }

        // Security check: Verify user has access to results
        if (!$this->hasQuizAccess($quiz, $userId)) {
            return $this->errorResponse(api_message('access_denied_to_quiz_results'), 403);
        }

        $detailedResults = $attempt->getDetailedResults();

        // Sanitize results based on quiz settings
        if (!$quiz->show_correct_answers) {
            $detailedResults = collect($detailedResults)->map(function ($result) {
                unset($result['result']['is_correct']);
                return $result;
            });
        }

        if (!$quiz->show_explanations) {
            $detailedResults = collect($detailedResults)->map(function ($result) {
                unset($result['explanation']);
                return $result;
            });
        }

        return $this->successResponse([
            'attempt' => $attempt,
            'detailed_results' => $detailedResults,
        ], api_message('quiz_results_retrieved_successfully'));
    }

    /**
     * Calculate score with additional security validation.
     */
    private function calculateSecureScore(Quiz $quiz, array $answers): array
    {
        $totalPoints = 0;
        $earnedPoints = 0;
        
        foreach ($quiz->questions as $question) {
            $totalPoints += $question->points;
            
            if (isset($answers[$question->id])) {
                $userAnswer = $answers[$question->id];
                
                // Additional validation for different question types
                if (!$question->validateAnswer($userAnswer)) {
                    continue; // Skip invalid answers
                }
                
                $earnedPoints += $question->calculateScore($userAnswer);
            }
        }
        
        return [
            'earned_points' => $earnedPoints,
            'total_points' => $totalPoints,
            'percentage' => $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 2) : 0,
        ];
    }

    /**
     * Check if user has access to the quiz.
     */
    private function hasQuizAccess(Quiz $quiz, int $userId): bool
    {
        // Check course access
        if ($quiz->course) {
            return $quiz->course->canAccess($userId);
        }
        
        // Check lesson access
        if ($quiz->lesson) {
            return $quiz->lesson->canAccess($userId);
        }
        
        return false;
    }
}
