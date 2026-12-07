<?php

namespace App\Http\Requests\Customers;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'label' => ['sometimes', 'string', 'max:60'],
            'province' => ['sometimes', 'string', 'max:80'],
            'city' => ['sometimes', 'string', 'max:80'],
            'area' => ['sometimes', 'nullable', 'string', 'max:120'],
            'address_line' => ['sometimes', 'string', 'max:500'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'place_id' => ['sometimes', 'nullable', 'string', 'max:255'],
            'formatted_address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'landmark' => ['sometimes', 'nullable', 'string', 'max:255'],
            'delivery_instructions' => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
