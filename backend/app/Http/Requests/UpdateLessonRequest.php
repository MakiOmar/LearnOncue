<?php

namespace App\Http\Requests;

use App\Models\Lesson;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lesson = $this->route('lesson') ?? $this->route('course');
        if (! $lesson instanceof Lesson) {
            $lesson = Lesson::find($lesson);
        }

        return $lesson instanceof Lesson && ($this->user()?->can('update', $lesson) ?? false);
    }

    public function rules(): array
    {
        return array_merge([
            'title' => 'sometimes|required|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'type' => 'sometimes|required|in:text,video,live,audio,document,interactive,assignment,quiz,file',
            'content' => 'nullable|string',
            'video_url' => 'nullable|string',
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
        ], app(TranslationWriteService::class)->nestedTranslationRules(['title', 'description', 'content'], 65535));
    }
}
