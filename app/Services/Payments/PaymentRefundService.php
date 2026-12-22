<?php

namespace App\Services\Payments;

use App\Models\ExperienceBooking;
use App\Models\Order;
use App\Models\Payment;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentRefundService
{
    public function refund(Payment $payment, string $reason, bool $mock = true): Payment
    {
        if ($payment->status !== 'successful') {
            throw ValidationException::withMessages([
                'payment' => ['Only successful payments can be refunded.'],
            ]);
        }

        return DB::transaction(function () use ($payment, $reason, $mock) {
            $payment->forceFill([
                'status' => 'refunded',
                'provider_status' => $mock ? 'REFUNDED_MOCK' : 'REFUNDED',
                'refunded_at' => now(),
                'refund_reason' => $reason,
                'meta' => array_merge($payment->meta ?? [], [
                    'refund' => [
                        'mock' => $mock,
                        'reason' => $reason,
                        'at' => now()->toIso8601String(),
                    ],
                ]),
            ])->save();

            if ($payment->order_id) {
                $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->first();
                $order?->forceFill([
                    'payment_status' => 'refunded',
                    'order_status' => 'cancelled',
                ])->save();
            }

            if ($payment->experience_booking_id) {
                ExperienceBooking::query()->whereKey($payment->experience_booking_id)->update([
                    'payment_status' => 'refunded',
                    'status' => 'cancelled',
                ]);
            }

            Audit::log(
                'payment.refunded',
                $payment,
                "Payment {$payment->transaction_reference} refunded",
                ['status' => 'successful'],
                ['status' => 'refunded', 'reason' => $reason, 'mock' => $mock],
            );

            return $payment->fresh(['order', 'user']);
        });
    }
}
