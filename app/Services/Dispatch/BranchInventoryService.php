<?php

namespace App\Services\Dispatch;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WineVariant;
use Illuminate\Validation\ValidationException;

class BranchInventoryService
{
    /**
     * @param  list<array{wine_variant_id: int, quantity: int, label?: string}>  $lines
     */
    public function canFulfil(Warehouse $warehouse, array $lines): bool
    {
        return $this->blockingLine($warehouse, $lines) === null;
    }

    /**
     * @param  list<array{wine_variant_id: int, quantity: int, label?: string}>  $lines
     */
    public function blockingLine(Warehouse $warehouse, array $lines): ?string
    {
        foreach ($lines as $line) {
            $available = $this->available((int) $warehouse->id, (int) $line['wine_variant_id']);
            if ($available < (int) $line['quantity']) {
                return $line['label'] ?? 'an item';
            }
        }

        return null;
    }

    public function available(int $warehouseId, int $variantId): int
    {
        $row = Inventory::query()
            ->where('warehouse_id', $warehouseId)
            ->where('wine_variant_id', $variantId)
            ->first();

        if (! $row) {
            return 0;
        }

        return max(0, (int) $row->quantity - (int) $row->quantity_reserved);
    }

    public function totalAvailable(int $variantId): int
    {
        $sum = Inventory::query()
            ->where('wine_variant_id', $variantId)
            ->selectRaw('COALESCE(SUM(quantity - quantity_reserved), 0) as available')
            ->value('available');

        return max(0, (int) $sum);
    }

    /**
     * @param  list<array{wine_variant_id: int, quantity: int, label?: string}>  $lines
     */
    public function reserve(Warehouse $warehouse, Order $order, array $lines): void
    {
        $rows = $this->lockRows($warehouse, $lines);

        foreach ($lines as $line) {
            $row = $rows->get((int) $line['wine_variant_id']);
            $available = $row ? max(0, (int) $row->quantity - (int) $row->quantity_reserved) : 0;
            if (! $row || $available < (int) $line['quantity']) {
                throw ValidationException::withMessages([
                    'cart' => ['Insufficient stock for '.($line['label'] ?? 'an item').'.'],
                ]);
            }
        }

        foreach ($lines as $line) {
            $row = $rows->get((int) $line['wine_variant_id']);
            $row->quantity_reserved = (int) $row->quantity_reserved + (int) $line['quantity'];
            $row->save();

            $this->record($warehouse, (int) $line['wine_variant_id'], (int) $line['quantity'], $order, 'reserve');
        }

        $order->forceFill(['stock_state' => 'reserved'])->save();
    }

    public function commit(Order $order): void
    {
        if ($order->stock_state === 'committed' || $order->warehouse_id === null) {
            return;
        }

        if ($order->stock_state !== 'reserved') {
            return;
        }

        $order->loadMissing('items');
        $lines = $this->linesFromOrder($order);
        $warehouse = Warehouse::query()->findOrFail($order->warehouse_id);
        $rows = $this->lockRows($warehouse, $lines);

        foreach ($lines as $line) {
            $row = $rows->get((int) $line['wine_variant_id']);
            if (! $row || (int) $row->quantity_reserved < (int) $line['quantity'] || (int) $row->quantity < (int) $line['quantity']) {
                throw ValidationException::withMessages([
                    'order' => ['Reserved stock could not be confirmed for this order.'],
                ]);
            }

            $row->quantity = (int) $row->quantity - (int) $line['quantity'];
            $row->quantity_reserved = (int) $row->quantity_reserved - (int) $line['quantity'];
            $row->save();
            $this->record($warehouse, (int) $line['wine_variant_id'], (int) $line['quantity'], $order, 'commit');
        }

        $order->forceFill(['stock_state' => 'committed'])->save();
    }

    public function release(Order $order): void
    {
        if ($order->stock_state !== 'reserved' || $order->warehouse_id === null) {
            return;
        }

        $order->loadMissing('items');
        $lines = $this->linesFromOrder($order);
        $warehouse = Warehouse::query()->find($order->warehouse_id);
        if (! $warehouse) {
            $order->forceFill(['stock_state' => 'released'])->save();

            return;
        }

        $rows = $this->lockRows($warehouse, $lines);
        foreach ($lines as $line) {
            $row = $rows->get((int) $line['wine_variant_id']);
            if (! $row) {
                continue;
            }
            $row->quantity_reserved = max(0, (int) $row->quantity_reserved - (int) $line['quantity']);
            $row->save();
            $this->record($warehouse, (int) $line['wine_variant_id'], (int) $line['quantity'], $order, 'release');
        }

        $order->forceFill(['stock_state' => 'released'])->save();
    }

    public function restoreCommitted(Order $order): void
    {
        if ($order->stock_state !== 'committed' || $order->warehouse_id === null) {
            return;
        }

        $order->loadMissing('items');
        $lines = $this->linesFromOrder($order);
        $warehouse = Warehouse::query()->findOrFail($order->warehouse_id);
        $rows = $this->lockRows($warehouse, $lines, createMissing: true);

        foreach ($lines as $line) {
            $row = $rows->get((int) $line['wine_variant_id']);
            $row->quantity = (int) $row->quantity + (int) $line['quantity'];
            $row->save();
            $this->record($warehouse, (int) $line['wine_variant_id'], (int) $line['quantity'], $order, 'return');
        }

        $order->forceFill(['stock_state' => 'released'])->save();
    }

    public function syncVariant(int $variantId): void
    {
        $available = (int) Inventory::query()
            ->where('wine_variant_id', $variantId)
            ->selectRaw('COALESCE(SUM(quantity - quantity_reserved), 0) as available')
            ->value('available');

        WineVariant::query()->whereKey($variantId)->update([
            'stock_quantity' => max(0, $available),
        ]);
    }

    /**
     * @param  list<array{wine_variant_id: int, quantity: int, label?: string}>  $lines
     */
    private function lockRows(Warehouse $warehouse, array $lines, bool $createMissing = false)
    {
        $variantIds = collect($lines)->pluck('wine_variant_id')->map(fn ($id) => (int) $id)->unique()->sort()->values();

        if ($createMissing) {
            foreach ($variantIds as $variantId) {
                Inventory::query()->firstOrCreate(
                    ['warehouse_id' => $warehouse->id, 'wine_variant_id' => $variantId],
                    ['quantity' => 0, 'quantity_reserved' => 0],
                );
            }
        }

        return Inventory::query()
            ->where('warehouse_id', $warehouse->id)
            ->whereIn('wine_variant_id', $variantIds)
            ->orderBy('wine_variant_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('wine_variant_id');
    }

    /**
     * @return list<array{wine_variant_id: int, quantity: int, label?: string}>
     */
    private function linesFromOrder(Order $order): array
    {
        return $order->items->map(fn ($item) => [
            'wine_variant_id' => (int) $item->wine_variant_id,
            'quantity' => (int) $item->quantity,
            'label' => $item->wineVariant?->label ?? 'item',
        ])->all();
    }

    private function record(Warehouse $warehouse, int $variantId, int $quantity, Order $order, string $note): void
    {
        $type = match ($note) {
            'commit' => 'sale',
            'return' => 'return',
            default => 'adjustment',
        };

        StockMovement::query()->create([
            'warehouse_id' => $warehouse->id,
            'wine_variant_id' => $variantId,
            'type' => $type,
            'quantity' => $quantity,
            'reference_type' => Order::class,
            'reference_id' => $order->id,
            'notes' => $note,
        ]);
    }
}
