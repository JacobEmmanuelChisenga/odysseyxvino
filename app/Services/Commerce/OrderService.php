<?php

namespace App\Services\Commerce;

use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderService
{
    public function listForUser(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return Order::query()
            ->with(['items.wineVariant.wine', 'payments', 'deliveries', 'warehouse', 'deliveryZone', 'deliveryTimeSlot', 'address'])
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate($perPage);
    }

    public function findForUser(User $user, int $orderId): Order
    {
        return Order::query()
            ->with(['items.wineVariant.wine', 'payments', 'deliveries.deliveryDriver.user', 'warehouse', 'deliveryZone', 'deliveryTimeSlot', 'address'])
            ->where('user_id', $user->id)
            ->whereKey($orderId)
            ->firstOrFail();
    }

    public function deliveryForUser(User $user, int $orderId): ?Delivery
    {
        $order = $this->findForUser($user, $orderId);

        return $order->deliveries()->with('deliveryDriver.user')->latest('id')->first();
    }
}
