<?php

namespace App\Http\Requests;

use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHomepageSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return RoleHelper::isAdmin($this->user());
    }

    public function rules(): array
    {
        return [
            'sort_order' => 'sometimes|integer|min:0',
            'is_visible' => 'sometimes|boolean',
            'config' => 'sometimes|array',
        ];
    }
}
