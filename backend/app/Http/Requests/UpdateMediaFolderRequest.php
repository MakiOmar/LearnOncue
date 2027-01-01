<?php

namespace App\Http\Requests;

use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMediaFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return RoleHelper::isAdmin($user) || RoleHelper::isTeacher($user);
    }

    public function rules(): array
    {
        return [
            'name' => 'string|max:255',
            'description' => 'nullable|string',
        ];
    }
}
