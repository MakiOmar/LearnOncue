<?php

namespace App\Http\Requests;

use App\Models\Currency;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class StoreCurrencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Currency::class) ?? false;
    }

    public function rules(TranslationWriteService $translations): array
    {
        return array_merge([
            'code' => 'required|string|max:3|unique:currencies,code',
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'symbol' => 'prohibited',
            'symbol_ar' => 'prohibited',
            'position' => 'required|in:before,after',
            'decimal_places' => 'integer|min:0|max:4',
            'decimal_separator' => 'string|max:1',
            'thousands_separator' => 'string|max:1',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'is_base' => 'boolean',
            'sort_order' => 'integer|min:0',
        ], $translations->nestedTranslationRules(['name', 'symbol'], 255, true, ['name', 'symbol']));
    }
}
