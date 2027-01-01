<?php

namespace App\Http\Requests;

use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;

class StoreManualPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return RoleHelper::isStudent($this->user());
    }

    public function rules(): array
    {
        return [
            'payment_method' => 'required|in:instapay,vodafone_cash,bank_transfer',
            'reference' => 'required|string|max:120',
            'notes' => 'nullable|string|max:500',
        ];
    }
}
