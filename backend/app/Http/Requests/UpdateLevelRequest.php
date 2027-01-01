<?php

namespace App\Http\Requests;

use App\Http\Middleware\SetValidationLocale;
use App\Models\Level;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        $level = $this->route('level');

        return $level instanceof Level
            && ($this->user()?->can('update', $level) ?? false);
    }

    public function rules(TranslationWriteService $translations): array
    {
        return array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'educational_stage_id' => 'sometimes|required|exists:educational_stages,id',
            'level_number' => 'sometimes|required|integer|min:1',
            'sort_order' => 'integer|min:0',
            'is_active' => 'boolean',
        ], $translations->nestedTranslationRules(['name'], 255));
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (! $this->exists('educational_stage_id') && ! $this->exists('level_number')) {
                return;
            }

            $level = $this->route('level');
            if (! $level instanceof Level) {
                return;
            }

            $taken = Level::query()
                ->where('id', '!=', $level->id)
                ->where('educational_stage_id', $this->input('educational_stage_id', $level->educational_stage_id))
                ->where('level_number', $this->input('level_number', $level->level_number))
                ->exists();

            if ($taken) {
                $validator->errors()->add('level_number', SetValidationLocale::message('level_number_taken'));
            }
        });
    }
}
