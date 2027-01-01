<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:student,teacher',
            'language_preference' => 'nullable|string|in:Arabic,English',
            'educational_stage_id' => 'nullable|exists:educational_stages,id',
            'level_id' => 'nullable|exists:levels,id',
            'school_id' => 'prohibited',
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date',
        ];
    }
}
