<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use Illuminate\Support\Collection;

class CourseOutline
{
    public static function lesson(Lesson $lesson): array
    {
        return [
            'id' => $lesson->id,
            'title' => $lesson->title,
            'title_ar' => $lesson->title_ar,
            'title_en' => $lesson->title_en,
            'slug' => $lesson->slug,
            'type' => $lesson->type,
            'order_index' => $lesson->order_index,
            'duration_minutes' => $lesson->duration_minutes,
            'is_preview' => (bool) $lesson->is_preview,
            'is_free' => (bool) $lesson->is_free,
            'status' => $lesson->status,
            'quiz_id' => $lesson->quiz?->id,
        ];
    }

    public static function quiz(Quiz $quiz): array
    {
        return [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'title_ar' => $quiz->title_ar,
            'title_en' => $quiz->title_en,
            'lesson_id' => $quiz->lesson_id,
            'type' => $quiz->type,
            'status' => $quiz->status,
            'passing_score' => $quiz->passing_score,
            'time_limit_minutes' => $quiz->time_limit_minutes,
        ];
    }

    public static function applyToCourse(Course $course, bool $outlineOnly): void
    {
        if (! $outlineOnly) {
            return;
        }

        if ($course->relationLoaded('lessons')) {
            $course->setRelation(
                'lessons',
                $course->lessons->map(fn (Lesson $lesson) => (object) self::lesson($lesson))->values()
            );
        }

        if ($course->relationLoaded('quizzes')) {
            $course->setRelation(
                'quizzes',
                $course->quizzes->map(fn (Quiz $quiz) => (object) self::quiz($quiz))->values()
            );
        }

        $course->unsetRelation('enrollments');
    }

    public static function hideLessonBodies(Collection $lessons): Collection
    {
        return $lessons->map(function (Lesson $lesson) {
            $lesson->makeHidden([
                'content',
                'video_url',
                'audio_url',
                'document_url',
                'file_url',
                'attachments',
                'interactive_content',
                'resources',
            ]);

            return $lesson;
        });
    }
}
