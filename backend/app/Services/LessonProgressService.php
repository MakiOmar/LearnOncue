<?php

namespace App\Services;

use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;

class LessonProgressService
{
    public function record(Lesson $lesson, int $userId, float $percentage, int $timeSpent = 0, int $watchTime = 0): LessonProgress
    {
        $lesson->loadMissing('course');
        $progress = $this->row($lesson, $userId);
        $progress->updateProgress($percentage, $timeSpent, $watchTime);

        return $progress->fresh();
    }

    public function complete(Lesson $lesson, int $userId): LessonProgress
    {
        $lesson->loadMissing('course');
        $progress = $this->row($lesson, $userId);
        $progress->complete();

        return $progress->fresh();
    }

    public function enrollmentFor(Lesson $lesson, int $userId): ?CourseEnrollment
    {
        $lesson->loadMissing('course');

        return $lesson->course->enrollments()->where('user_id', $userId)->first();
    }

    private function row(Lesson $lesson, int $userId): LessonProgress
    {
        $progress = LessonProgress::query()->firstOrCreate(
            [
                'user_id' => $userId,
                'lesson_id' => $lesson->id,
            ],
            [
                'status' => 'in_progress',
                'progress_percentage' => 0,
                'started_at' => now(),
                'last_accessed_at' => now(),
            ]
        );
        $progress->setRelation('lesson', $lesson);

        return $progress;
    }
}
