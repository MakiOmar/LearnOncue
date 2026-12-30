<?php

namespace App\Http\Requests;

use App\Models\Content;
use App\Support\ContentRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Content::class) ?? false;
    }

    public function rules(): array
    {
        return ContentRules::rules(false, $this->user());
    }
}
