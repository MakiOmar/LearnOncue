<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => 'nullable|string|max:255',
            'language_preference' => 'nullable|string|in:Arabic,English',
            'educational_stage_id' => 'nullable|exists:educational_stages,id',
            'level_id' => 'nullable|exists:levels,id',
            'confirm_level' => 'sometimes|boolean',
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date',
            'profile_image' => 'nullable|string',
        ];
    }
}
