<?php

namespace App\Http\Requests;

use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLayoutVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return RoleHelper::isAdmin($this->user());
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'sort_order' => 'sometimes|integer|min:0',
            'style' => 'sometimes|array',
            'config' => 'sometimes|array',
            'translations' => 'sometimes|array',
            'translations.*.tagline' => 'nullable|string|max:255',
            'translations.*.footer_line' => 'nullable|string|max:2000',
        ];
    }
}
