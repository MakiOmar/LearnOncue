<?php

namespace App\Http\Requests;

use App\Models\Subject;
use App\Services\TranslationWriteService;
use App\Support\SubjectRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Subject::class) ?? false;
    }

    public function rules(TranslationWriteService $translations): array
    {
        return SubjectRules::rules(false, null, $translations);
    }
}
