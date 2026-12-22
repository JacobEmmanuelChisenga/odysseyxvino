<?php

namespace App\Services\Notifications;

use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderUpdatedNotification;

class CustomerOrderNotifier
{
    public function __construct(
        private readonly ExpoPushService $push,
    ) {}

    public function orderPlaced(Order $order): void
    {
        $user = $this->customer($order);
        if (! $user) {
            return;
        }

        $title = 'Order placed';
        $body = "Your order {$order->order_number} was placed successfully.";

        $user->notify(new OrderPlacedNotification($order));
        $this->push->sendToUser($user->id, $title, $body, $this->payload($order, 'order_placed'));
    }

    public function statusChanged(Order $order, string $to): void
    {
        $copy = $this->statusCopy($order, $to);
        if ($copy === null) {
            return;
        }

        $this->notifyCustomer($order, $copy['type'], $copy['title'], $copy['body']);
    }

    public function paymentFailed(Order $order): void
    {
        $this->notifyCustomer(
            $order,
            'order_payment_failed',
            'Payment failed',
            "Payment for order {$order->order_number} did not go through. You can try again from the order.",
        );
    }

    /**
     * @return array{type:string,title:string,body:string}|null
     */
    private function statusCopy(Order $order, string $to): ?array
    {
        return match ($to) {
            'confirmed' => [
                'type' => 'order_confirmed',
                'title' => 'Order confirmed',
                'body' => "Payment received. Order {$order->order_number} is confirmed.",
            ],
            'processing' => [
                'type' => 'order_processing',
                'title' => 'Order in progress',
                'body' => "Your order {$order->order_number} is being prepared.",
            ],
            'packed' => [
                'type' => 'order_packed',
                'title' => 'Order packed',
                'body' => "Your order {$order->order_number} is packed and ready for delivery.",
            ],
            'dispatched' => [
                'type' => 'order_dispatched',
                'title' => 'Out for delivery',
                'body' => "Your order {$order->order_number} is on the way.",
            ],
            'delivered' => [
                'type' => 'order_delivered',
                'title' => 'Order delivered',
                'body' => "Your order {$order->order_number} has been delivered.",
            ],
            'cancelled' => [
                'type' => 'order_cancelled',
                'title' => 'Order cancelled',
                'body' => "Your order {$order->order_number} was cancelled.",
            ],
            default => null,
        };
    }

    private function notifyCustomer(Order $order, string $type, string $title, string $body): void
    {
        $user = $this->customer($order);
        if (! $user) {
            return;
        }

        $user->notify(new OrderUpdatedNotification($order, $type, $title, $body));
        $this->push->sendToUser($user->id, $title, $body, $this->payload($order, $type));
    }

    private function customer(Order $order): ?User
    {
        $order->loadMissing('user');

        return $order->user;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Order $order, string $type): array
    {
        return [
            'type' => $type,
            'order_id' => $order->id,
            'order_number' => $order->order_number,
        ];
    }
}
