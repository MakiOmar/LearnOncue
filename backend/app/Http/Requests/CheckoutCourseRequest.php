<?php

namespace App\Http\Requests;

use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return RoleHelper::isStudent($this->user());
    }

    public function rules(): array
    {
        return [
            'method' => 'required|in:fawry,manual',
            'payment_method' => 'required_if:method,manual|nullable|in:instapay,vodafone_cash,bank_transfer',
            'reference' => 'required_if:method,manual|nullable|string|max:120',
            'notes' => 'nullable|string|max:1000',
            'phone' => 'nullable|string|max:30',
        ];
    }
}
