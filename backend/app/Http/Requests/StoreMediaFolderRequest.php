<?php

namespace App\Http\Requests;

use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;

class StoreMediaFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return RoleHelper::isAdmin($user) || RoleHelper::isTeacher($user);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:media_folders,id',
            'description' => 'nullable|string',
        ];
    }
}
