<?php

namespace App\Http\Requests;

use App\Models\Lesson;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lesson = $this->lesson();

        return $lesson instanceof Lesson && ($this->user()?->can('update', $lesson) ?? false);
    }

    public function rules(TranslationWriteService $translations): array
    {
        // Clients may echo the stored value, including the path of an uploaded video.
        $stored = $this->lesson()?->video_url;
        $videoRules = $stored !== null && $this->input('video_url') === $stored
            ? ['nullable', 'string']
            : ['nullable', 'string', 'url:http,https', 'regex:#^https?://#i'];

        return array_merge([
            'title' => 'prohibited',
            'title_ar' => 'prohibited',
            'title_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'description_en' => 'prohibited',
            'content' => 'prohibited',
            'type' => 'sometimes|required|in:text,video,live,audio,document,interactive,assignment,quiz,file',
            'video_url' => $videoRules,
            'audio_url' => 'nullable|string',
            'document_url' => 'nullable|string',
            'file_url' => 'nullable|string',
            'interactive_content' => 'nullable|string',
            'attachments' => 'nullable|array',
            'duration_minutes' => 'nullable|integer|min:0',
            'order_index' => 'nullable|integer|min:0',
            'status' => 'sometimes|required|in:draft,published,archived',
            'is_preview' => 'boolean',
            'is_published' => 'boolean',
            'is_free' => 'boolean',
            'price' => 'nullable|numeric|min:0',
            'thumbnail' => 'nullable|string',
            'learning_objectives' => 'nullable|array',
            'resources' => 'nullable|array',
            'scheduled_at' => 'nullable|date',
            'quiz_id' => 'nullable|exists:quizzes,id',
            'school_id' => 'prohibited',
        ], $translations->nestedTranslationRules(['title', 'description', 'content'], 65535));
    }

    private function lesson(): ?Lesson
    {
        $lesson = $this->route('lesson') ?? $this->route('course');

        return $lesson instanceof Lesson ? $lesson : Lesson::find($lesson);
    }
}
