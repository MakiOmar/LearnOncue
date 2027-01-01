<?php

namespace App\Http\Requests;

use App\Services\MediaService;
use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;

class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return RoleHelper::isAdmin($user) || RoleHelper::isTeacher($user);
    }

    public function rules(MediaService $media): array
    {
        return [
            'file' => 'required|file|max:'.($media->getMaxFileSize() / 1024),
            'title' => 'nullable|string|max:255',
            'alt_text' => 'nullable|string',
            'caption' => 'nullable|string',
            'description' => 'nullable|string',
            'folder_id' => 'nullable|exists:media_folders,id',
        ];
    }
}
