<?php

namespace App\Services\Dispatch;

use App\Models\Order;
use App\Models\OrderStatusEvent;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\AdminAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BranchOrderService
{
    /** @var array<string, string> */
    private const TRANSITIONS = [
        'pending' => 'confirmed',
        'confirmed' => 'processing',
        'processing' => 'packed',
        'packed' => 'dispatched',
    ];

    public function queryFor(User $user): Builder
    {
        $query = Order::query()->with([
            'items.wineVariant.wine',
            'user',
            'warehouse',
            'deliveryZone',
            'statusEvents.user',
        ])->latest('id');

        $warehouseIds = $this->assignedWarehouseIds($user);
        if ($warehouseIds !== null) {
            $query->whereIn('warehouse_id', $warehouseIds);
        }

        return $query;
    }

    public function findFor(User $user, int $orderId): Order
    {
        $order = $this->queryFor($user)->whereKey($orderId)->first();

        if (! $order) {
            abort(404);
        }

        return $order;
    }

    public function transition(User $user, Order $order, string $to): Order
    {
        return DB::transaction(function () use ($user, $order, $to) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->assertCanAccess($user, $locked);

            $expected = self::TRANSITIONS[$locked->order_status] ?? null;
            if ($expected !== $to) {
                throw ValidationException::withMessages([
                    'order' => ["This order cannot move from {$locked->order_status} to {$to}."],
                ]);
            }

            if ($locked->order_status === 'pending' && $locked->payment_status !== 'paid') {
                throw ValidationException::withMessages([
                    'order' => ['Confirm the order only after payment has been received.'],
                ]);
            }

            $from = $locked->order_status;
            $locked->forceFill(['order_status' => $to])->save();

            OrderStatusEvent::query()->create([
                'order_id' => $locked->id,
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => $user->id,
            ]);

            return $locked->fresh([
                'items.wineVariant.wine',
                'user',
                'warehouse',
                'deliveryZone',
                'statusEvents.user',
            ]);
        });
    }

    public function restrictWarehouseRole(Builder $query, User $user, string $column = 'warehouse_id'): Builder
    {
        if (AdminAccess::normalizedRole($user) !== 'warehouse') {
            return $query;
        }

        return $query->whereIn($column, $this->assignedWarehouseIds($user) ?? []);
    }

    /**
     * Null means every warehouse. An empty list means no assigned branch.
     *
     * @return Collection<int, int>|null
     */
    public function assignedWarehouseIds(User $user): ?Collection
    {
        if ($this->seesAllBranches($user)) {
            return null;
        }

        return Warehouse::query()
            ->where('manager_id', $user->id)
            ->pluck('id')
            ->when($user->warehouse_id, fn (Collection $ids) => $ids->push((int) $user->warehouse_id))
            ->unique()
            ->values();
    }

    private function seesAllBranches(User $user): bool
    {
        return AdminAccess::isAdmin($user) || AdminAccess::normalizedRole($user) === 'operations';
    }

    private function assertCanAccess(User $user, Order $order): void
    {
        $ids = $this->assignedWarehouseIds($user);
        if ($ids === null) {
            return;
        }

        if ($order->warehouse_id === null || ! $ids->contains((int) $order->warehouse_id)) {
            abort(404);
        }
    }
}
