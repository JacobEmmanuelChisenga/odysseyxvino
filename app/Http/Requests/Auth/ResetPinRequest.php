<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ResetPinRequest extends FormRequest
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
            'pin' => ['required', 'string', 'regex:/^\d{'.$min.','.$max.'}$/'],
            'pin_confirmation' => ['required', 'same:pin'],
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
