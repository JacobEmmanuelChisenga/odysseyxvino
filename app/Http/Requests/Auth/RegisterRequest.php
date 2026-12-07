<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $min = (int) config('wine.pin.min_length', 4);
        $max = (int) config('wine.pin.max_length', 6);

        return [
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'otp' => $this->otpRules(),
            'name' => ['required', 'string', 'max:120'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'pin' => ['required', 'string', 'regex:/^\d{'.$min.','.$max.'}$/'],
            'pin_confirmation' => ['required', 'same:pin'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'marketing_consent' => ['sometimes', 'boolean'],
            'accept_terms' => ['required', 'accepted'],
            'accept_privacy' => ['required', 'accepted'],
            'terms_version' => ['sometimes', 'string', 'max:32'],
            'privacy_version' => ['sometimes', 'string', 'max:32'],
        ];
    }

    /**
     * @return list<string>
     */
    private function otpRules(): array
    {
        if (! config('wine.otp.enabled', true)) {
            return ['sometimes', 'nullable', 'string'];
        }

        return ['required', 'string', 'size:'.(int) config('wine.otp.length', 6)];
    }
}
