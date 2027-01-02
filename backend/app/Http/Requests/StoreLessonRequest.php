<?php

namespace App\Http\Requests;

use App\Models\Course;
use App\Models\Lesson;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class StoreLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');
        if (! $course instanceof Course) {
            $courseId = $course ?: $this->input('course_id');
            $course = $courseId ? Course::find($courseId) : null;
        }

        return $course instanceof Course && ($this->user()?->can('create', [Lesson::class, $course]) ?? false);
    }

    public function rules(TranslationWriteService $translations): array
    {
        return array_merge([
            'title' => 'prohibited',
            'title_ar' => 'prohibited',
            'title_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'description_en' => 'prohibited',
            'content' => 'prohibited',
            'course_id' => 'nullable|exists:courses,id',
            'type' => 'required|in:text,video,live,audio,document,interactive,assignment,quiz,file',
            'video_url' => ['nullable', 'string', 'url:http,https', 'regex:#^https?://#i'],
            'audio_url' => 'nullable|string',
            'document_url' => 'nullable|string',
            'interactive_content' => 'nullable|string',
            'attachments' => 'nullable|array',
            'duration_minutes' => 'nullable|integer|min:0',
            'order_index' => 'nullable|integer|min:0',
            'is_preview' => 'boolean',
            'is_published' => 'boolean',
            'is_free' => 'boolean',
            'price' => 'nullable|numeric|min:0',
            'file_url' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'learning_objectives' => 'nullable|array',
            'resources' => 'nullable|array',
            'scheduled_at' => 'nullable|date|after:now',
            'quiz_id' => 'nullable|exists:quizzes,id',
            'school_id' => 'prohibited',
        ], $translations->nestedTranslationRules(['title', 'description', 'content'], 65535, true, ['title']));
    }
}
