<?php

namespace App\Http\Requests;

use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCurrencySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return RoleHelper::isAdmin($this->user());
    }

    public function rules(): array
    {
        return [
            'multi_currency_enabled' => 'boolean',
            'default_currency_id' => 'nullable|exists:currencies,id',
            'exchange_rate_source' => 'required|in:manual,api',
            'api_provider' => 'nullable|string|max:50',
            'api_key' => 'nullable|string|max:255',
            'update_interval_hours' => 'integer|min:1|max:168',
            'auto_update_enabled' => 'boolean',
        ];
    }
}
