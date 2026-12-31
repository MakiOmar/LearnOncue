<?php

namespace App\Http\Requests;

use App\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;

class BulkSubjectOperationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $action = $this->input('action');

        if ($action === 'delete') {
            return $this->user()?->can('bulkDelete', Subject::class) ?? false;
        }

        return $this->user()?->can('bulkUpdate', Subject::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'action' => 'required|in:activate,deactivate,delete',
            'subject_ids' => 'required|array|min:1|max:500',
            'subject_ids.*' => 'integer|distinct|exists:subjects,id',
        ];
    }
}
