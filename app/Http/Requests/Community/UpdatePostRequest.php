<?php

namespace App\Http\Requests\Community;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'content' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'post_type' => ['sometimes', 'string', Rule::in(['drinking', 'pairing', 'recommendation', 'question', 'general'])],
            'wine_id' => ['sometimes', 'nullable', 'integer', 'exists:wines,id'],
            'image' => ['sometimes', 'nullable', 'image', 'max:5120'],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('wine_id') && $this->input('wine_id') === '') {
            $this->merge(['wine_id' => null]);
        }
    }
}
