<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuizController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the quizzes.
     */
    public function index(Request $request)
    {
        $query = Quiz::with([
            'course:id,title,title_ar,title_en',
            'lesson:id,title,title_ar,title_en',
            'questions:id,quiz_id,question,type,points,order_index'
        ]);

        // Filters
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

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        if (in_array($sortBy, ['title', 'created_at', 'published_at'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $quizzes = $query->paginate($perPage);

        return $this->successResponse($quizzes, 'Quizzes retrieved successfully');
    }

    /**
     * Store a newly created quiz.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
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
        ]);

        // Validate that either course_id or lesson_id is provided
        if (empty($validated['course_id']) && empty($validated['lesson_id'])) {
            return $this->errorResponse('Either course_id or lesson_id must be provided', 400);
        }

        DB::beginTransaction();
        try {
            $quiz = Quiz::create($validated);
            $quiz->load([
                'course:id,title,title_ar,title_en',
                'lesson:id,title,title_ar,title_en'
            ]);

            DB::commit();
            return $this->successResponse($quiz, 'Quiz created successfully', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create quiz: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified quiz.
     */
    public function show(Quiz $quiz)
    {
        // Check if user can access this quiz (unless they're admin)
        $user = auth()->user();
        if ($user && $user->role !== 'admin') {
            // Check if user can access the course this quiz belongs to
            if (!$quiz->course->canAccess($user->id)) {
                return $this->errorResponse('User does not have access to this quiz', 403);
            }
        }

        $quiz->load([
            'course:id,title,title_ar,title_en',
            'lesson:id,title,title_ar,title_en',
            'questions' => function ($query) {
                $query->with(['options' => function ($q) {
                    $q->orderBy('order_index');
                }])->orderBy('order_index');
            }
        ]);

        return $this->successResponse($quiz, 'Quiz retrieved successfully');
    }

    /**
     * Update the specified quiz.
     */
    public function update(Request $request, Quiz $quiz)
    {
        $validated = $request->validate([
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
        ]);

        DB::beginTransaction();
        try {
            // Update published_at if status changed to published
            if (isset($validated['status']) && $validated['status'] === 'published' && !$quiz->published_at) {
                $validated['published_at'] = now();
            }

            $quiz->update($validated);
            $quiz->load([
                'course:id,title,title_ar,title_en',
                'lesson:id,title,title_ar,title_en'
            ]);

            DB::commit();
            return $this->successResponse($quiz, 'Quiz updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update quiz: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified quiz.
     */
    public function destroy(Quiz $quiz)
    {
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
     * Get quiz questions for attempt.
     */
    public function questions(Quiz $quiz)
    {
        $questions = $quiz->getQuestionsForAttempt();
        
        return $this->successResponse($questions, 'Quiz questions retrieved successfully');
    }

    /**
     * Start a quiz attempt.
     */
    public function start(Request $request, Quiz $quiz)
    {
        $userId = $request->user()->id;

        // Check if user can attempt the quiz
        if (!$quiz->canAttempt($userId)) {
            return $this->errorResponse('User cannot attempt this quiz', 403);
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
        ]);

        $userId = $request->user()->id;
        $attempt = QuizAttempt::where('id', $validated['attempt_id'])
            ->where('user_id', $userId)
            ->where('quiz_id', $quiz->id)
            ->first();

        if (!$attempt) {
            return $this->errorResponse('Quiz attempt not found', 404);
        }

        if ($attempt->status !== 'in_progress') {
            return $this->errorResponse('Quiz attempt is not in progress', 400);
        }

        DB::beginTransaction();
        try {
            // Calculate score
            $scoreData = $quiz->calculateScore($validated['answers']);
            
            // Prepare results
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

            DB::commit();
            return $this->successResponse([
                'attempt' => $attempt,
                'score_data' => $scoreData,
                'results' => $results,
            ], 'Quiz submitted successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to submit quiz: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get quiz attempts for a user.
     */
    public function attempts(Request $request, Quiz $quiz)
    {
        $userId = $request->user()->id;
        $attempts = $quiz->getUserAttempts($userId);

        return $this->successResponse($attempts, 'Quiz attempts retrieved successfully');
    }

    /**
     * Get quiz results for a user.
     */
    public function results(Request $request, Quiz $quiz)
    {
        $userId = $request->user()->id;
        $attempt = $quiz->getAttemptForUser($userId);

        if (!$attempt) {
            return $this->errorResponse('No quiz attempt found', 404);
        }

        if (!$attempt->canReview()) {
            return $this->errorResponse('Quiz results are not available for review', 403);
        }

        $detailedResults = $attempt->getDetailedResults();

        return $this->successResponse([
            'attempt' => $attempt,
            'detailed_results' => $detailedResults,
        ], 'Quiz results retrieved successfully');
    }

    /**
     * Get quiz statistics.
     */
    public function stats(Quiz $quiz)
    {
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
            $passedAttempts = $completedAttempts->filter(function ($attempt) use ($quiz) {
                return $attempt->percentage >= $quiz->passing_score;
            })->count();
            
            $stats['pass_rate'] = round(($passedAttempts / $completedAttempts->count()) * 100, 2);
        }

        return $this->successResponse($stats, 'Quiz statistics retrieved successfully');
    }

    /**
     * Get quizzes by course.
     */
    public function byCourse($courseId)
    {
        $quizzes = Quiz::with(['lesson:id,title,title_ar,title_en'])
            ->where('course_id', $courseId)
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->successResponse($quizzes, 'Course quizzes retrieved successfully');
    }

    /**
     * Get quizzes by lesson.
     */
    public function byLesson($lessonId)
    {
        $quizzes = Quiz::where('lesson_id', $lessonId)
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->successResponse($quizzes, 'Lesson quizzes retrieved successfully');
    }

    /**
     * Force publish quiz (Admin only).
     */
    public function forcePublish(Quiz $quiz)
    {
        DB::beginTransaction();
        try {
            $quiz->update([
                'status' => 'published',
                'published_at' => now(),
            ]);

            DB::commit();
            return $this->successResponse($quiz, 'Quiz force published successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to force publish quiz: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Reset quiz attempts (Admin only).
     */
    public function resetAttempts(Request $request, Quiz $quiz)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'reset_all' => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            if ($validated['reset_all'] ?? false) {
                // Reset all attempts for the quiz
                $deletedCount = $quiz->attempts()->delete();
                $message = "All quiz attempts reset successfully. {$deletedCount} attempts deleted.";
            } elseif (isset($validated['user_id'])) {
                // Reset attempts for specific user
                $deletedCount = $quiz->attempts()->where('user_id', $validated['user_id'])->delete();
                $message = "Quiz attempts reset successfully for user. {$deletedCount} attempts deleted.";
            } else {
                return $this->errorResponse('Either user_id or reset_all must be provided', 422);
            }

            DB::commit();
            return $this->successResponse([
                'deleted_count' => $deletedCount,
                'quiz_id' => $quiz->id,
            ], $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to reset quiz attempts: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get all quiz attempts (Admin only).
     */
    public function getAllAttempts(Quiz $quiz)
    {
        $attempts = $quiz->attempts()
            ->with(['user:id,name,email'])
            ->orderBy('started_at', 'desc')
            ->paginate(15);

        return $this->successResponse($attempts, 'All quiz attempts retrieved successfully');
    }

    /**
     * Store a new question for a quiz.
     */
    public function storeQuestion(Request $request, Quiz $quiz)
    {
        $request->validate([
            'question' => 'required|string|max:1000',
            'type' => 'required|in:multiple_choice,true_false,short_answer,essay',
            'points' => 'required|integer|min:0|max:100',
            'explanation' => 'nullable|string|max:1000',
            'order_index' => 'required|integer|min:1'
        ]);

        $question = $quiz->questions()->create([
            'question' => $request->question,
            'type' => $request->type,
            'points' => $request->points,
            'explanation' => $request->explanation,
            'order_index' => $request->order_index
        ]);

        return $this->successResponse($question, 'Question created successfully');
    }

    /**
     * Store a new option for a quiz question.
     */
    public function storeOption(Request $request, $questionId)
    {
        $request->validate([
            'option_text' => 'required|string|max:500',
            'is_correct' => 'required|boolean',
            'order_index' => 'required|integer|min:1'
        ]);

        $question = \App\Models\QuizQuestion::findOrFail($questionId);

        $option = $question->options()->create([
            'option_text' => $request->option_text,
            'is_correct' => $request->is_correct,
            'order_index' => $request->order_index
        ]);

        return $this->successResponse($option, 'Option created successfully');
    }

    /**
     * Update a quiz question option.
     */
    public function updateOption(Request $request, $optionId)
    {
        $request->validate([
            'option_text' => 'required|string|max:500',
            'is_correct' => 'required|boolean',
            'order_index' => 'required|integer|min:1'
        ]);

        $option = \App\Models\QuizOption::findOrFail($optionId);
        $option->update($request->only(['option_text', 'is_correct', 'order_index']));

        return $this->successResponse($option, 'Option updated successfully');
    }

    /**
     * Delete a quiz question option.
     */
    public function destroyOption($optionId)
    {
        $option = \App\Models\QuizOption::findOrFail($optionId);
        $option->delete();

        return $this->successResponse(null, 'Option deleted successfully');
    }
}
