<?php

namespace App\Services\Experiences;

use App\Models\ExperienceBooking;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\PaymentRefundService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExperienceBookingCancellationService
{
    private const UNPAID_PAYMENT_STATUSES = ['pending', 'failed'];

    /** Cancel from app only before the experience is underway — change details by cancelling and rebooking. */
    private const CANCELLABLE_BOOKING_STATUSES = ['pending', 'awaiting_chef', 'confirmed', 'paid'];

    public function __construct(
        private readonly PaymentRefundService $refunds,
    ) {}

    public function customerMayCancel(ExperienceBooking $booking): bool
    {
        try {
            $this->assertCustomerMayCancel($booking);

            return true;
        } catch (ValidationException) {
            return false;
        }
    }

    public function cancelByCustomer(User $user, ExperienceBooking $booking): ExperienceBooking
    {
        if ((int) $booking->user_id !== (int) $user->id) {
            abort(404);
        }

        $mockRefund = (bool) config('lenco.mock_mode', false);

        return DB::transaction(function () use ($booking, $mockRefund) {
            $locked = ExperienceBooking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertCustomerMayCancel($locked);

            $payments = Payment::query()
                ->where('experience_booking_id', $locked->id)
                ->get();

            $refundedPaid = false;
            foreach ($payments as $payment) {
                if ($payment->status === 'successful') {
                    $this->refunds->refund($payment, 'Customer cancelled in app', $mockRefund);
                    $refundedPaid = true;

                    continue;
                }

                if ($payment->status === 'pending') {
                    $payment->forceFill([
                        'status' => 'failed',
                        'provider_status' => 'cancelled',
                        'failed_at' => $payment->failed_at ?? now(),
                        'meta' => array_merge($payment->meta ?? [], [
                            'cancelled_by_customer_at' => now()->toIso8601String(),
                        ]),
                    ])->save();
                }
            }

            if (! $refundedPaid) {
                $locked->forceFill([
                    'status' => 'cancelled',
                    'payment_status' => in_array($locked->payment_status, self::UNPAID_PAYMENT_STATUSES, true)
                        ? 'failed'
                        : $locked->payment_status,
                ])->save();
            }

            return $locked->fresh(['chef', 'menu', 'addons', 'address']);
        });
    }

    private function assertCustomerMayCancel(ExperienceBooking $booking): void
    {
        if ($booking->status === 'cancelled') {
            throw ValidationException::withMessages([
                'booking' => ['This experience booking is already cancelled.'],
            ]);
        }

        if ($booking->payment_status === 'refunded') {
            throw ValidationException::withMessages([
                'booking' => ['This booking has already been refunded.'],
            ]);
        }

        if (! in_array($booking->status, self::CANCELLABLE_BOOKING_STATUSES, true)) {
            throw ValidationException::withMessages([
                'booking' => ['This booking can no longer be cancelled from the app. Book again or contact Odyssey X Vino for help.'],
            ]);
        }

        if ($booking->payment_status === 'paid') {
            $hasSuccessful = Payment::query()
                ->where('experience_booking_id', $booking->id)
                ->where('status', 'successful')
                ->exists();

            if (! $hasSuccessful) {
                throw ValidationException::withMessages([
                    'booking' => ['Payment is still processing. Try again in a moment or contact support.'],
                ]);
            }
        }
    }
}