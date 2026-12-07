<?php

namespace App\Services\Operations;

use App\Models\Delivery;
use App\Support\Audit;
use Illuminate\Validation\ValidationException;

class DriverDeliveryService
{
    /**
     * @var array<string, list<string>>
     */
    private array $transitions = [
        'pending' => ['picked_up'],
        'assigned' => ['picked_up'],
        'confirmed' => ['picked_up'],
        'ready_for_delivery' => ['picked_up'],
        'picked_up' => ['out_for_delivery', 'delivered'],
        'in_transit' => ['delivered', 'failed'],
        'out_for_delivery' => ['delivered', 'failed'],
    ];

    public function markPickedUp(Delivery $delivery): Delivery
    {
        return $this->advance($delivery, 'picked_up', ['picked_up_at' => now()]);
    }

    public function markOutForDelivery(Delivery $delivery): Delivery
    {
        return $this->advance($delivery, 'out_for_delivery', ['out_for_delivery_at' => now()]);
    }

    public function markDelivered(Delivery $delivery): Delivery
    {
        return $this->advance($delivery, 'delivered', ['delivered_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function advance(Delivery $delivery, string $nextStatus, array $extra = []): Delivery
    {
        $from = $delivery->status;
        $allowed = $this->transitions[$from] ?? [];

        if ($from !== $nextStatus && ! in_array($nextStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => ["Cannot move this delivery from {$from} to {$nextStatus}."],
            ]);
        }

        $delivery->fill(array_merge(['status' => $nextStatus], $extra));
        $delivery->save();

        $orderStatus = match ($nextStatus) {
            'picked_up', 'out_for_delivery', 'in_transit' => 'dispatched',
            'delivered' => 'delivered',
            default => null,
        };

        if ($orderStatus && $delivery->order) {
            $delivery->order->update(['order_status' => $orderStatus]);
        }

        Audit::log(
            'delivery.status_updated',
            $delivery,
            "Delivery marked {$nextStatus}",
            ['status' => $from],
            ['status' => $nextStatus],
        );

        return $delivery->fresh(['order.user', 'deliveryDriver.user']);
    }
}
