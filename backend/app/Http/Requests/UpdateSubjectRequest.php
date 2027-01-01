<?php

namespace App\Http\Requests;

use App\Models\Subject;
use App\Services\TranslationWriteService;
use App\Support\SubjectRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $subject = $this->route('subject');

        return $subject instanceof Subject && ($this->user()?->can('update', $subject) ?? false);
    }

    public function rules(TranslationWriteService $translations): array
    {
        $subject = $this->route('subject');

        return SubjectRules::rules(true, $subject instanceof Subject ? $subject->id : null, $translations);
    }
}
