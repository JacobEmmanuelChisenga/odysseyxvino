<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\Notifications\CustomerOrderNotifier;

class OrderObserver
{
    public function __construct(
        private readonly CustomerOrderNotifier $notifier,
    ) {}

    public function created(Order $order): void
    {
        $this->notifier->orderPlaced($order);
    }

    public function updated(Order $order): void
    {
        if ($order->wasChanged('order_status')) {
            $this->notifier->statusChanged($order, (string) $order->order_status);
        }

        if (
            $order->wasChanged('payment_status')
            && $order->payment_status === 'failed'
            && $order->order_status !== 'cancelled'
        ) {
            $this->notifier->paymentFailed($order);
        }
    }
}
