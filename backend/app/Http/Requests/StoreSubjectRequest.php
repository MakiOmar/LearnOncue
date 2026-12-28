<?php

namespace App\Http\Requests;

use App\Models\Subject;
use App\Support\BilingualName;
use App\Support\SubjectRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Subject::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        BilingualName::fill($this);
    }

    public function rules(): array
    {
        return SubjectRules::rules(false, null);
    }
}
