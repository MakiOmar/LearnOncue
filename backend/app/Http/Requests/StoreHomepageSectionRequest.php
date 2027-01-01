<?php

namespace App\Http\Requests;

use App\Support\Homepage\SectionTypeRegistry;
use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHomepageSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return RoleHelper::isAdmin($this->user());
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(SectionTypeRegistry::all()))],
            'key' => 'sometimes|string|max:120',
            'sort_order' => 'sometimes|integer|min:0',
            'config' => 'sometimes|array',
        ];
    }
}
