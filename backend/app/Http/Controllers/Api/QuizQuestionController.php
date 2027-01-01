<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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

    public function __construct(private QuizGradingService $gradingService)
    {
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
    public function storeQuestion(Request $request, Quiz $quiz)
    {
        if (! $this->gradingService->userCanManageQuiz($quiz, (int) $request->user()->id)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        $validated = $this->validateQuestionPayload($request);
        $translations = NestedTranslations::pull($validated);

        $validated['question'] = NestedTranslations::defaultText($translations, 'question');
        $question = DB::transaction(function () use ($quiz, $validated, $translations, $request) {
            $question = $quiz->questions()->create($validated);
            app(TranslationWriteService::class)->syncQuizQuestion($question, $translations);

            if ($request->has('options') && is_array($request->options)) {
                $this->syncQuestionOptions($question, $request->options, false);
            }

            return $question;
        });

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

        DB::transaction(function () use ($question, $validated, $translations, $request) {
            $question->update($validated);
            app(TranslationWriteService::class)->syncQuizQuestion($question, $translations);

            if ($request->has('options') && is_array($request->options)) {
                $this->syncQuestionOptions($question, $request->options, true);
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

            app(TranslationWriteService::class)->syncQuizOption($option, $optionTranslations);
            $keptIds[] = $option->id;
        }

        if ($preserveIds) {
            $question->options()->whereNotIn('id', $keptIds ?: [0])->delete();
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
