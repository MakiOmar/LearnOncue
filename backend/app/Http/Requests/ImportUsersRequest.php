<?php

namespace App\Http\Requests;

use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;

class ImportUsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return RoleHelper::isAdmin($this->user());
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('update_existing')) {
            $this->merge([
                'update_existing' => filter_var($this->input('update_existing'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $this->input('update_existing'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'file' => 'required|file|extensions:csv|mimes:csv,txt|max:2048',
            'update_existing' => 'boolean',
        ];
    }
}
