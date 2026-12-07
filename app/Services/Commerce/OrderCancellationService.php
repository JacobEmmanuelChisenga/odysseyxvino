<?php

namespace App\Services\Commerce;

use App\Models\Order;
use App\Models\User;
use App\Models\WineVariant;
use App\Services\Payments\PaymentRefundService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderCancellationService
{
    /** Customer may cancel before fulfilment is underway (driver assigned / in transit). */
    private const CANCELLABLE_ORDER_STATUSES = ['pending', 'confirmed', 'processing', 'packed'];

    private const UNPAID_PAYMENT_STATUSES = ['pending', 'failed'];

    private const BLOCKED_DELIVERY_STATUSES = [
        'picked_up',
        'in_transit',
        'out_for_delivery',
        'delivered',
        'assigned',
    ];

    public function __construct(
        private readonly PaymentRefundService $refunds,
    ) {}

    public function customerMayCancel(Order $order): bool
    {
        try {
            $this->assertCustomerMayCancel($order);

            return true;
        } catch (ValidationException) {
            return false;
        }
    }

    public function cancelByCustomer(User $user, Order $order): Order
    {
        if ((int) $order->user_id !== (int) $user->id) {
            abort(404);
        }

        $mockRefund = (bool) config('lenco.mock_mode', false);

        return DB::transaction(function () use ($order, $mockRefund) {
            $locked = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->with(['items', 'payments', 'deliveries'])
                ->firstOrFail();

            $this->assertCustomerMayCancel($locked);

            foreach ($locked->items as $item) {
                if ($item->wine_variant_id) {
                    WineVariant::query()
                        ->whereKey($item->wine_variant_id)
                        ->increment('stock_quantity', (int) $item->quantity);
                }
            }

            $refundedPaid = false;
            foreach ($locked->payments as $payment) {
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

            foreach ($locked->deliveries as $delivery) {
                if ($delivery->status !== 'cancelled') {
                    $delivery->forceFill(['status' => 'cancelled'])->save();
                }
            }

            if (! $refundedPaid) {
                $locked->forceFill([
                    'order_status' => 'cancelled',
                    'payment_status' => in_array($locked->payment_status, self::UNPAID_PAYMENT_STATUSES, true)
                        ? 'failed'
                        : $locked->payment_status,
                ])->save();
            }

            return $locked->fresh([
                'items.wineVariant.wine',
                'payments',
                'deliveries',
                'deliveryZone',
                'deliveryTimeSlot',
                'address',
            ]);
        });
    }

    private function assertCustomerMayCancel(Order $order): void
    {
        if ($order->order_status === 'cancelled') {
            throw ValidationException::withMessages([
                'order' => ['This order is already cancelled.'],
            ]);
        }

        if ($order->payment_status === 'refunded') {
            throw ValidationException::withMessages([
                'order' => ['This order has already been refunded.'],
            ]);
        }

        if (! in_array($order->order_status, self::CANCELLABLE_ORDER_STATUSES, true)) {
            throw ValidationException::withMessages([
                'order' => ['This order can no longer be cancelled from the app. Contact support if you need help.'],
            ]);
        }

        $activeDelivery = $order->deliveries
            ->sortByDesc('id')
            ->first();

        if ($activeDelivery && in_array($activeDelivery->status, self::BLOCKED_DELIVERY_STATUSES, true)) {
            throw ValidationException::withMessages([
                'order' => ['Delivery has already started. This order cannot be cancelled.'],
            ]);
        }

        if ($order->payment_status === 'paid' && $order->payments->where('status', 'successful')->isEmpty()) {
            throw ValidationException::withMessages([
                'order' => ['Payment is still processing. Try again in a moment or contact support.'],
            ]);
        }
    }
}