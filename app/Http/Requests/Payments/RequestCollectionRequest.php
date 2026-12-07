<?php

namespace App\Http\Requests\Payments;

use Illuminate\Foundation\Http\FormRequest;

class RequestCollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'amount' => ['required_without:experience_booking_id', 'numeric', 'min:1'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'payment_method' => ['sometimes', 'in:mtn_momo,airtel_money'],
            'order_id' => ['sometimes', 'nullable', 'integer', 'exists:orders,id', 'prohibits:experience_booking_id'],
            'experience_booking_id' => ['sometimes', 'nullable', 'integer', 'exists:experience_bookings,id', 'prohibits:order_id'],
            'payer_message' => ['sometimes', 'nullable', 'string', 'max:160'],
            'payee_note' => ['sometimes', 'nullable', 'string', 'max:160'],
            'idempotency_key' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }
}