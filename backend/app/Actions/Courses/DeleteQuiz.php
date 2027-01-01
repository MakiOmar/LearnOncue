<?php

namespace App\Actions\Courses;

use App\Models\Quiz;
use Illuminate\Support\Facades\DB;

class DeleteQuiz
{
    /**
     * @return string|null The reason the delete was refused.
     */
    public function handle(Quiz $quiz): ?string
    {
        return DB::transaction(function () use ($quiz) {
            Quiz::query()->whereKey($quiz->id)->lockForUpdate()->first(['id']);

            if ($quiz->attempts()->exists()) {
                return api_message('cannot_delete_quiz_with_attempts');
            }

            $quiz->delete();

            return null;
        });
    }
}
