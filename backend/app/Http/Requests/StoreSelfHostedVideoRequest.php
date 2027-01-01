<?php

namespace App\Http\Requests;

use App\Models\Lesson;
use Illuminate\Foundation\Http\FormRequest;

class StoreSelfHostedVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lesson = $this->route('lesson');

        return $lesson instanceof Lesson && ($this->user()?->can('update', $lesson) ?? false);
    }

    public function rules(): array
    {
        return [
            'file' => 'required|file|extensions:mp4,webm,mov|mimetypes:video/mp4,application/mp4,video/webm,video/quicktime|max:512000',
        ];
    }
}
