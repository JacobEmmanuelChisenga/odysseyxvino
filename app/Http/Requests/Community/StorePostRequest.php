<?php

namespace App\Http\Requests\Community;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'content' => ['nullable', 'string', 'max:2000'],
            'post_type' => ['nullable', 'string', Rule::in(['drinking', 'pairing', 'recommendation', 'question', 'general'])],
            'wine_id' => ['nullable', 'integer', 'exists:wines,id'],
            'chat_room_id' => ['nullable', 'integer', 'exists:chat_rooms,id'],
            'image' => ['nullable', 'image', 'max:5120'],
        ];
    }
}
