<?php

namespace App\Http\Requests;

use App\Http\Middleware\SetValidationLocale;
use App\Models\Level;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Level::class) ?? false;
    }

    public function rules(TranslationWriteService $translations): array
    {
        return array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'educational_stage_id' => 'required|exists:educational_stages,id',
            'level_number' => 'required|integer|min:1',
            'sort_order' => 'integer|min:0',
            'is_active' => 'boolean',
        ], $translations->nestedTranslationRules(['name'], 255, true, ['name']));
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['educational_stage_id', 'level_number'])) {
                return;
            }

            $taken = Level::query()
                ->where('educational_stage_id', $this->input('educational_stage_id'))
                ->where('level_number', $this->input('level_number'))
                ->exists();

            if ($taken) {
                $validator->errors()->add('level_number', SetValidationLocale::message('level_number_taken'));
            }
        });
    }
}
