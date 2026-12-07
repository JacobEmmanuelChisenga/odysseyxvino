<?php

namespace App\Http\Requests\Commerce;

use Illuminate\Foundation\Http\FormRequest;

class AddCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'wine_variant_id' => ['required', 'integer', 'exists:wine_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }
}
