<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'payment_method' => $this->payment_method,
            'provider' => $this->provider,
            'phone' => $this->phone,
            'transaction_reference' => $this->transaction_reference,
            'external_id' => $this->external_id,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'provider_status' => $this->provider_status,
            'mock' => (bool) data_get($this->meta, 'mock', false),
            'payer_message' => $this->payer_message,
            'paid_at' => optional($this->paid_at)?->toIso8601String(),
            'failed_at' => optional($this->failed_at)?->toIso8601String(),
            'created_at' => optional($this->created_at)?->toIso8601String(),
            'instructions' => $this->status === 'pending'
                ? (
                    data_get($this->meta, 'mock')
                        ? 'Mock mode: approve or fail this payment from the app using the mock resolve endpoint.'
                        : 'Approve the mobile money prompt on your phone to complete payment.'
                )
                : null,
        ];
    }
}
