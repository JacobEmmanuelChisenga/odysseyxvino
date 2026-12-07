<?php

namespace App\Http\Requests\Customers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($userId)],
            'date_of_birth' => ['sometimes', 'date', 'before:today'],
            'chat_nickname' => ['sometimes', 'nullable', 'string', 'max:40', Rule::unique('customer_profiles', 'chat_nickname')->ignore($userId, 'user_id')],
            'marketing_consent' => ['sometimes', 'boolean'],
        ];
    }
}
