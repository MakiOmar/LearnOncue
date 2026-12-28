<?php

namespace App\Http\Requests;

use App\Models\Subject;
use App\Support\BilingualName;
use App\Support\SubjectRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $subject = $this->route('subject');

        return $subject instanceof Subject && ($this->user()?->can('update', $subject) ?? false);
    }

    protected function prepareForValidation(): void
    {
        BilingualName::fill($this);
    }

    public function rules(): array
    {
        $subject = $this->route('subject');

        return SubjectRules::rules(true, $subject instanceof Subject ? $subject->id : null);
    }
}
