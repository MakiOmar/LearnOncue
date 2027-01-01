<?php

namespace App\Http\Requests;

use App\Models\Content;
use App\Services\TranslationWriteService;
use App\Support\ContentRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $content = $this->route('content');

        return $content instanceof Content && ($this->user()?->can('update', $content) ?? false);
    }

    public function rules(TranslationWriteService $translations): array
    {
        return ContentRules::rules(true, $this->user(), $translations);
    }
}
