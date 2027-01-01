<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuizOptionRequest;
use App\Http\Requests\StoreQuizQuestionRequest;
use App\Http\Requests\UpdateQuizOptionRequest;
use App\Http\Requests\UpdateQuizQuestionRequest;
use App\Models\Quiz;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Services\QuizGradingService;
use App\Support\NestedTranslations;
use App\Support\TranslationApiHelper;
use App\Services\TranslationWriteService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizQuestionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private QuizGradingService $gradingService,
        private TranslationWriteService $translations,
    ) {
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

        $questions = $isManager
            ? $quiz->questions()->with(['options' => fn ($query) => $query->orderBy('order_index')])->orderBy('order_index')->get()
            : $quiz->getQuestionsForAttempt();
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
     * Store a new question for a quiz.
     */
    public function storeQuestion(StoreQuizQuestionRequest $request, Quiz $quiz)
    {
        $validated = $request->validated();
        $translations = NestedTranslations::pull($validated);
        $options = $validated['options'] ?? null;
        unset($validated['options']);

        $validated['question'] = NestedTranslations::defaultText($translations, 'question');
        $question = DB::transaction(function () use ($quiz, $validated, $translations, $options) {
            $question = $quiz->questions()->create($validated);
            $this->translations->syncQuizQuestion($question, $translations);

            if (is_array($options)) {
                $this->syncQuestionOptions($question, $options, false);
            }

            return $question;
        });

        return $this->successResponse($question->load('options'), api_message('question_created_successfully'), 201);
    }

    /**
     * Update a quiz question.
     */
    public function updateQuestion(UpdateQuizQuestionRequest $request, QuizQuestion $question)
    {
        $validated = $request->validated();
        $translations = NestedTranslations::pull($validated);
        $options = $validated['options'] ?? null;
        unset($validated['options']);

        DB::transaction(function () use ($question, $validated, $translations, $options) {
            $question->update($validated);
            $this->translations->syncQuizQuestion($question, $translations);

            if (is_array($options)) {
                $this->syncQuestionOptions($question, $options, true);
            }
        });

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

    public function storeOption(StoreQuizOptionRequest $request, $questionId)
    {
        $validated = $request->validated();
        $question = QuizQuestion::findOrFail($questionId);
        $translations = NestedTranslations::pull($validated);
        $option = $question->options()->create([
            'option_text' => NestedTranslations::defaultText($translations, 'option_text'),
            'is_correct' => $validated['is_correct'],
            'order_index' => $validated['order_index'],
            'explanation' => NestedTranslations::defaultText($translations, 'explanation') ?: null,
        ]);
        $this->translations->syncQuizOption($option, $translations);

        return $this->successResponse($option, api_message('option_created_successfully'), 201);
    }

    public function updateOption(UpdateQuizOptionRequest $request, $optionId)
    {
        $validated = $request->validated();
        $option = QuizOption::findOrFail($optionId);
        $translations = NestedTranslations::pull($validated);
        $option->update([
            'is_correct' => $validated['is_correct'],
            'order_index' => $validated['order_index'],
        ]);
        $this->translations->syncQuizOption($option, $translations);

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
     * @param  list<array<string, mixed>>  $options
     */
    private function syncQuestionOptions(QuizQuestion $question, array $options, bool $preserveIds): void
    {
        $keptIds = [];

        foreach ($options as $index => $optionData) {
            if (! is_array($optionData)) {
                continue;
            }

            $optionTranslations = is_array($optionData['translations'] ?? null) ? $optionData['translations'] : null;
            $attributes = [
                'option_text' => NestedTranslations::defaultText($optionTranslations, 'option_text'),
                'is_correct' => $optionData['is_correct'] ?? false,
                'order_index' => $optionData['order_index'] ?? ($index + 1),
                'explanation' => NestedTranslations::defaultText($optionTranslations, 'explanation') ?: null,
            ];

            $optionId = $preserveIds ? (int) ($optionData['id'] ?? 0) : 0;
            if ($optionId > 0) {
                $option = $question->options()->whereKey($optionId)->first();
                if (! $option) {
                    throw ValidationException::withMessages([
                        'options' => api_message('option_does_not_belong_to_this_question'),
                    ]);
                }
                $option->update($attributes);
            } else {
                $option = $question->options()->create($attributes);
            }

            $this->translations->syncQuizOption($option, $optionTranslations);
            $keptIds[] = $option->id;
        }

        if ($preserveIds) {
            $question->options()->whereNotIn('id', $keptIds ?: [0])->delete();
        }
    }
}
