<?php

namespace App\Http\Requests;

use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;

class StoreSiteLanguageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return RoleHelper::isAdmin($this->user());
    }

    public function rules(): array
    {
        return [
            'code' => 'required|string|max:5|unique:site_languages,code',
            'name' => 'required|string|max:255',
            'native_name' => 'required|string|max:255',
            'flag' => 'nullable|string|max:10',
            'is_rtl' => 'boolean',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer|min:0',
        ];
    }
}
