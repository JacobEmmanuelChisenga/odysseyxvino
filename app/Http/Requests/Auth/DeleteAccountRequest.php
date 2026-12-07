<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class DeleteAccountRequest extends FormRequest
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
            'pin' => ['required', 'string', 'regex:/^\d{'.$min.','.$max.'}$/'],
            'confirm' => ['required', 'accepted'],
        ];
    }
}