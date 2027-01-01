<?php

namespace App\Http\Requests;

use App\Models\Currency;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCurrencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $currency = $this->route('currency');

        return $currency instanceof Currency
            && ($this->user()?->can('update', $currency) ?? false);
    }

    public function rules(TranslationWriteService $translations): array
    {
        $currency = $this->route('currency');
        $currencyId = $currency instanceof Currency ? $currency->id : null;

        return array_merge([
            'code' => ['sometimes', 'required', 'string', 'max:3', Rule::unique('currencies')->ignore($currencyId)],
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'symbol' => 'prohibited',
            'symbol_ar' => 'prohibited',
            'position' => 'sometimes|required|in:before,after',
            'decimal_places' => 'integer|min:0|max:4',
            'decimal_separator' => 'string|max:1',
            'thousands_separator' => 'string|max:1',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'is_base' => 'boolean',
            'sort_order' => 'integer|min:0',
        ], $translations->nestedTranslationRules(['name', 'symbol'], 255));
    }
}
