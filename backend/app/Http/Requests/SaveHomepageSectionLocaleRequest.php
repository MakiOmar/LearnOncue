<?php

namespace App\Http\Requests;

use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;

class SaveHomepageSectionLocaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return RoleHelper::isAdmin($this->user());
    }

    public function rules(): array
    {
        return [
            'locale' => 'required|string|max:5',
            'fields' => 'required|array',
            'items' => 'sometimes|array',
        ];
    }
}
