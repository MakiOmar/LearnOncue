<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListQuizAttemptAllowancesRequest;
use App\Http\Requests\UpdateQuizAttemptAllowanceRequest;
use App\Models\Quiz;
use App\Models\User;
use App\Services\QuizAttemptLimitService;
use App\Support\Pagination;
use App\Traits\ApiResponse;

class QuizAttemptAllowanceController extends Controller
{
    use ApiResponse;

    public function __construct(private QuizAttemptLimitService $limits)
    {
    }

    public function index(ListQuizAttemptAllowancesRequest $request, Quiz $quiz)
    {
        return $this->successResponse(
            $this->limits->listForQuiz($quiz, Pagination::perPage($request)),
            api_message('quiz_attempt_allowances_retrieved'),
        );
    }

    public function update(UpdateQuizAttemptAllowanceRequest $request, Quiz $quiz, User $user)
    {
        $row = $this->limits->setAllowance($quiz, $user, (int) $request->validated('extra_attempts'), $request->user());

        if ($row === null) {
            return $this->notFoundResponse(api_message('no_quiz_attempt_found'));
        }

        return $this->successResponse($row, api_message('quiz_attempt_allowance_updated'));
    }
}
