<?php

namespace App\Http\Requests\Commerce;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'address_id' => ['required', 'integer', 'exists:addresses,id'],
            'delivery_date' => ['required', 'date', 'after_or_equal:today'],
            'delivery_time_slot_id' => ['required', 'integer', 'exists:delivery_time_slots,id'],
            'promotion_id' => ['nullable', 'integer', 'exists:promotions,id'],
            'delivery_notes' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            // Legacy clients may still send `notes`; map it in prepareForValidation.
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('notes') && ! $this->filled('delivery_notes')) {
            $this->merge(['delivery_notes' => $this->input('notes')]);
        }
    }
}
