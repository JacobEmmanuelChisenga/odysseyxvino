<?php

namespace App\Services\Dispatch;

use App\Models\Inventory;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferEvent;
use App\Models\StockTransferItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\AdminAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockTransferService
{
    public function __construct(private readonly BranchOrderService $branches) {}

    public function queryFor(User $user): Builder
    {
        $query = StockTransfer::query()
            ->with([
                'fromWarehouse',
                'toWarehouse',
                'initiator',
                'approver',
                'dispatcher',
                'receiver',
                'items.wineVariant.wine',
                'items.transfer',
                'events.user',
            ])
            ->latest('id');

        $warehouseIds = $this->branches->assignedWarehouseIds($user);
        if ($warehouseIds !== null) {
            $query->where(function (Builder $transfers) use ($warehouseIds) {
                $transfers->whereIn('from_warehouse_id', $warehouseIds)
                    ->orWhereIn('to_warehouse_id', $warehouseIds);
            });
        }

        return $query;
    }

    public function findFor(User $user, int $id): StockTransfer
    {
        $transfer = $this->queryFor($user)->whereKey($id)->first();

        if (! $transfer) {
            abort(404);
        }

        return $transfer;
    }

    /**
     * @param  list<array{wine_variant_id: int, quantity: int}>  $lines
     */
    public function create(User $user, int $fromWarehouseId, int $toWarehouseId, array $lines, ?string $notes = null): StockTransfer
    {
        $this->assertStaff($user);
        $lines = $this->normalizeRequestLines($lines);
        $this->assertDifferentWarehouses($fromWarehouseId, $toWarehouseId);
        $this->assertCanSendFrom($user, $fromWarehouseId);
        $this->assertAvailable($fromWarehouseId, $lines);

        return DB::transaction(function () use ($user, $fromWarehouseId, $toWarehouseId, $lines, $notes) {
            $transfer = StockTransfer::query()->create([
                'transfer_number' => 'TRF-'.Str::ulid(),
                'from_warehouse_id' => $fromWarehouseId,
                'to_warehouse_id' => $toWarehouseId,
                'initiated_by' => $user->id,
                'status' => 'draft',
                'notes' => $notes,
            ]);

            $transfer->forceFill([
                'transfer_number' => $this->numberFor($transfer->id),
            ])->save();

            $this->replaceItems($transfer, $lines);
            $this->event($transfer, 'created', null, 'draft', $user, $notes);

            return $this->fresh($transfer);
        });
    }

    /**
     * @param  list<array{wine_variant_id: int, quantity: int}>  $lines
     */
    public function update(User $user, StockTransfer $transfer, int $fromWarehouseId, int $toWarehouseId, array $lines, ?string $notes = null): StockTransfer
    {
        return DB::transaction(function () use ($user, $transfer, $fromWarehouseId, $toWarehouseId, $lines, $notes) {
            $locked = $this->lock($transfer);
            $this->assertVisible($user, $locked);
            $this->assertStatus($locked, 'draft', 'Only a draft transfer can be edited.');
            $this->assertCanSendFrom($user, $fromWarehouseId);

            $lines = $this->normalizeRequestLines($lines);
            $this->assertDifferentWarehouses($fromWarehouseId, $toWarehouseId);
            $this->assertAvailable($fromWarehouseId, $lines);

            $locked->forceFill([
                'from_warehouse_id' => $fromWarehouseId,
                'to_warehouse_id' => $toWarehouseId,
                'notes' => $notes,
            ])->save();

            $this->replaceItems($locked, $lines);

            return $this->fresh($locked);
        });
    }

    public function submit(User $user, StockTransfer $transfer): StockTransfer
    {
        return DB::transaction(function () use ($user, $transfer) {
            $locked = $this->lock($transfer);
            $this->assertVisible($user, $locked);
            $this->assertStatus($locked, 'draft', 'Only a draft transfer can be submitted.');
            $this->assertCanSendFrom($user, (int) $locked->from_warehouse_id);
            $locked->load('items');
            $this->assertAvailable((int) $locked->from_warehouse_id, $this->linesFromItems($locked));

            $from = $locked->status;
            $locked->forceFill(['status' => 'requested'])->save();
            $this->event($locked, 'submitted', $from, 'requested', $user);

            return $this->fresh($locked);
        });
    }

    public function approve(User $user, StockTransfer $transfer): StockTransfer
    {
        return DB::transaction(function () use ($user, $transfer) {
            $locked = $this->lock($transfer);
            $this->assertVisible($user, $locked);
            $this->assertCentral($user);
            $this->assertStatus($locked, 'requested', 'Only a requested transfer can be approved.');
            $locked->load('items');

            $rows = $this->lockInventory((int) $locked->from_warehouse_id, $locked->items->pluck('wine_variant_id'));

            foreach ($locked->items as $item) {
                $row = $rows->get((int) $item->wine_variant_id);
                $available = $row ? max(0, (int) $row->quantity - (int) $row->quantity_reserved) : 0;
                if (! $row || $available < (int) $item->quantity_requested) {
                    throw ValidationException::withMessages([
                        'transfer' => ['The sending warehouse no longer has enough available stock to approve this transfer.'],
                    ]);
                }
            }

            foreach ($locked->items as $item) {
                $row = $rows->get((int) $item->wine_variant_id);
                $row->quantity_reserved = (int) $row->quantity_reserved + (int) $item->quantity_requested;
                $row->save();
                $this->movement($locked, (int) $locked->from_warehouse_id, (int) $item->wine_variant_id, (int) $item->quantity_requested, $user, 'reserve');
            }

            $from = $locked->status;
            $locked->forceFill([
                'status' => 'approved',
                'approved_by' => $user->id,
            ])->save();
            $this->event($locked, 'approved', $from, 'approved', $user);

            return $this->fresh($locked);
        });
    }

    /**
     * @param  list<array{id: int, quantity_dispatched: int}>|null  $lines
     */
    public function dispatch(User $user, StockTransfer $transfer, ?array $lines = null): StockTransfer
    {
        return DB::transaction(function () use ($user, $transfer, $lines) {
            $locked = $this->lock($transfer);
            $this->assertVisible($user, $locked);
            $this->assertStatus($locked, 'approved', 'Only an approved transfer can be dispatched.');
            $this->assertSendingWarehouse($user, $locked);
            $locked->load('items');

            $quantities = $this->dispatchQuantities($locked, $lines);
            if (array_sum($quantities) < 1) {
                throw ValidationException::withMessages([
                    'transfer' => ['Dispatch at least one bottle, or cancel the transfer.'],
                ]);
            }

            $rows = $this->lockInventory((int) $locked->from_warehouse_id, $locked->items->pluck('wine_variant_id'));

            foreach ($locked->items as $item) {
                $send = $quantities[$item->id];
                $row = $rows->get((int) $item->wine_variant_id);
                if (! $row || (int) $row->quantity < $send || (int) $row->quantity_reserved < (int) $item->quantity_requested) {
                    throw ValidationException::withMessages([
                        'transfer' => ['Reserved stock for this transfer could not be dispatched.'],
                    ]);
                }
            }

            foreach ($locked->items as $item) {
                $send = $quantities[$item->id];
                $row = $rows->get((int) $item->wine_variant_id);
                $row->quantity = (int) $row->quantity - $send;
                $row->quantity_reserved = (int) $row->quantity_reserved - (int) $item->quantity_requested;
                $row->save();

                $item->forceFill(['quantity_dispatched' => $send])->save();

                if ($send > 0) {
                    $this->movement($locked, (int) $locked->from_warehouse_id, (int) $item->wine_variant_id, $send, $user, 'dispatch');
                }

                $unsent = (int) $item->quantity_requested - $send;
                if ($unsent > 0) {
                    $this->movement($locked, (int) $locked->from_warehouse_id, (int) $item->wine_variant_id, $unsent, $user, 'release');
                }
            }

            $from = $locked->status;
            $locked->forceFill([
                'status' => 'dispatched',
                'dispatched_by' => $user->id,
                'dispatched_at' => now(),
            ])->save();
            $this->event($locked, 'dispatched', $from, 'dispatched', $user);

            return $this->fresh($locked);
        });
    }

    /**
     * @param  list<array{id: int, quantity_received: int, discrepancy_reason?: string|null}>  $lines
     */
    public function receive(User $user, StockTransfer $transfer, array $lines): StockTransfer
    {
        return DB::transaction(function () use ($user, $transfer, $lines) {
            $locked = $this->lock($transfer);
            $this->assertVisible($user, $locked);
            $this->assertStatus($locked, 'dispatched', 'Only a dispatched transfer can be received.');
            $this->assertReceivingWarehouse($user, $locked);
            $locked->load('items');

            $received = $this->receiptQuantities($locked, $lines);
            $variantIds = $locked->items->pluck('wine_variant_id');
            $this->ensureInventory((int) $locked->to_warehouse_id, $variantIds);
            $rows = $this->lockInventory((int) $locked->to_warehouse_id, $variantIds);

            $discrepancies = [];

            foreach ($locked->items as $item) {
                $count = $received[$item->id]['quantity'];
                $reason = $received[$item->id]['reason'];
                $short = (int) $item->quantity_dispatched - $count;

                if ($short > 0 && ! in_array($reason, ['missing', 'damaged'], true)) {
                    throw ValidationException::withMessages([
                        'transfer' => ['Record whether the missing bottles are missing or damaged.'],
                    ]);
                }

                $row = $rows->get((int) $item->wine_variant_id);
                $row->quantity = (int) $row->quantity + $count;
                $row->save();

                if ($count > 0) {
                    $this->movement($locked, (int) $locked->to_warehouse_id, (int) $item->wine_variant_id, $count, $user, 'receive');
                }

                $item->forceFill([
                    'quantity_received' => $count,
                    'discrepancy_quantity' => $short,
                    'discrepancy_reason' => $short > 0 ? $reason : null,
                ])->save();

                if ($short > 0) {
                    $discrepancies[] = $short.' '.($reason === 'damaged' ? 'damaged' : 'missing');
                }
            }

            $from = $locked->status;
            $locked->forceFill([
                'status' => 'received',
                'received_by' => $user->id,
                'received_at' => now(),
                'has_discrepancy' => $discrepancies !== [],
            ])->save();
            $this->event($locked, 'received', $from, 'received', $user);

            if ($discrepancies !== []) {
                $this->event($locked, 'discrepancy', 'received', 'received', $user, implode('; ', $discrepancies));
            }

            return $this->fresh($locked);
        });
    }

    public function cancel(User $user, StockTransfer $transfer, ?string $notes = null): StockTransfer
    {
        return DB::transaction(function () use ($user, $transfer, $notes) {
            $locked = $this->lock($transfer);
            $this->assertVisible($user, $locked);
            $this->assertCanSendFrom($user, (int) $locked->from_warehouse_id);

            if (! in_array($locked->status, ['draft', 'requested', 'approved'], true)) {
                throw ValidationException::withMessages([
                    'transfer' => ['A transfer can only be cancelled before it is dispatched.'],
                ]);
            }

            if ($locked->status === 'approved') {
                $locked->load('items');
                $rows = $this->lockInventory((int) $locked->from_warehouse_id, $locked->items->pluck('wine_variant_id'));
                foreach ($locked->items as $item) {
                    $row = $rows->get((int) $item->wine_variant_id);
                    if ($row) {
                        $row->quantity_reserved = max(0, (int) $row->quantity_reserved - (int) $item->quantity_requested);
                        $row->save();
                        $this->movement($locked, (int) $locked->from_warehouse_id, (int) $item->wine_variant_id, (int) $item->quantity_requested, $user, 'release');
                    }
                }
            }

            $from = $locked->status;
            $locked->forceFill(['status' => 'cancelled'])->save();
            $this->event($locked, 'cancelled', $from, 'cancelled', $user, $notes);

            return $this->fresh($locked);
        });
    }

    public function canSubmit(User $user, StockTransfer $transfer): bool
    {
        return $transfer->status === 'draft' && $this->sendsFrom($user, (int) $transfer->from_warehouse_id);
    }

    public function canApprove(User $user, StockTransfer $transfer): bool
    {
        return $transfer->status === 'requested' && $this->isCentral($user);
    }

    public function canDispatch(User $user, StockTransfer $transfer): bool
    {
        return $transfer->status === 'approved' && $this->sendsFrom($user, (int) $transfer->from_warehouse_id) && ! $this->isCentral($user);
    }

    public function canReceive(User $user, StockTransfer $transfer): bool
    {
        if ($transfer->status !== 'dispatched' || $this->isCentral($user)) {
            return false;
        }

        $ids = $this->branches->assignedWarehouseIds($user);

        return $ids !== null && $ids->contains((int) $transfer->to_warehouse_id);
    }

    public function canCancel(User $user, StockTransfer $transfer): bool
    {
        return in_array($transfer->status, ['draft', 'requested', 'approved'], true)
            && $this->sendsFrom($user, (int) $transfer->from_warehouse_id);
    }

    public function canEdit(User $user, StockTransfer $transfer): bool
    {
        return $transfer->status === 'draft' && $this->sendsFrom($user, (int) $transfer->from_warehouse_id);
    }

    private function fresh(StockTransfer $transfer): StockTransfer
    {
        return $transfer->fresh([
            'fromWarehouse',
            'toWarehouse',
            'initiator',
            'approver',
            'dispatcher',
            'receiver',
            'items.wineVariant.wine',
            'items.transfer',
            'events.user',
        ]);
    }

    private function lock(StockTransfer $transfer): StockTransfer
    {
        return StockTransfer::query()->whereKey($transfer->id)->lockForUpdate()->firstOrFail();
    }

    /**
     * @param  list<array{wine_variant_id: int, quantity: int}>  $lines
     */
    private function replaceItems(StockTransfer $transfer, array $lines): void
    {
        $transfer->items()->delete();

        foreach ($lines as $line) {
            $transfer->items()->create([
                'wine_variant_id' => $line['wine_variant_id'],
                'quantity_requested' => $line['quantity'],
            ]);
        }
    }

    /**
     * @param  list<array{wine_variant_id?: int, quantity?: int}>  $lines
     * @return list<array{wine_variant_id: int, quantity: int}>
     */
    private function normalizeRequestLines(array $lines): array
    {
        if ($lines === []) {
            throw ValidationException::withMessages([
                'items' => ['Add at least one wine to the transfer.'],
            ]);
        }

        $normalized = [];
        foreach ($lines as $line) {
            $variantId = (int) ($line['wine_variant_id'] ?? 0);
            $quantity = (int) ($line['quantity'] ?? $line['quantity_requested'] ?? 0);
            if ($variantId < 1 || $quantity < 1) {
                throw ValidationException::withMessages([
                    'items' => ['Each line needs a wine and a quantity of at least 1.'],
                ]);
            }
            if (isset($normalized[$variantId])) {
                throw ValidationException::withMessages([
                    'items' => ['Each wine can only appear once on a transfer.'],
                ]);
            }
            $normalized[$variantId] = [
                'wine_variant_id' => $variantId,
                'quantity' => $quantity,
            ];
        }

        return array_values($normalized);
    }

    /**
     * @return list<array{wine_variant_id: int, quantity: int}>
     */
    private function linesFromItems(StockTransfer $transfer): array
    {
        return $transfer->items->map(fn (StockTransferItem $item) => [
            'wine_variant_id' => (int) $item->wine_variant_id,
            'quantity' => (int) $item->quantity_requested,
        ])->all();
    }

    /**
     * @param  list<array{wine_variant_id: int, quantity: int}>  $lines
     */
    private function assertAvailable(int $warehouseId, array $lines): void
    {
        foreach ($lines as $line) {
            $available = app(BranchInventoryService::class)->available($warehouseId, $line['wine_variant_id']);
            if ($available < $line['quantity']) {
                throw ValidationException::withMessages([
                    'transfer' => ['The sending warehouse does not have enough available stock.'],
                ]);
            }
        }
    }

    private function assertDifferentWarehouses(int $fromWarehouseId, int $toWarehouseId): void
    {
        if ($fromWarehouseId === $toWarehouseId) {
            throw ValidationException::withMessages([
                'transfer' => ['A warehouse cannot transfer stock to itself.'],
            ]);
        }

        if (! Warehouse::query()->whereKey($fromWarehouseId)->exists() || ! Warehouse::query()->whereKey($toWarehouseId)->exists()) {
            throw ValidationException::withMessages([
                'transfer' => ['Choose a sending warehouse and a receiving warehouse.'],
            ]);
        }
    }

    private function assertCanSendFrom(User $user, int $warehouseId): void
    {
        if (! $this->sendsFrom($user, $warehouseId)) {
            abort(403);
        }
    }

    private function sendsFrom(User $user, int $warehouseId): bool
    {
        if ($this->isCentral($user)) {
            return true;
        }

        $ids = $this->branches->assignedWarehouseIds($user);

        return $ids !== null && $ids->contains($warehouseId);
    }

    private function assertSendingWarehouse(User $user, StockTransfer $transfer): void
    {
        if ($this->isCentral($user) || ! $this->sendsFrom($user, (int) $transfer->from_warehouse_id)) {
            throw ValidationException::withMessages([
                'transfer' => ['Dispatch is confirmed by the sending warehouse.'],
            ]);
        }
    }

    private function assertReceivingWarehouse(User $user, StockTransfer $transfer): void
    {
        $ids = $this->branches->assignedWarehouseIds($user);
        $allowed = ! $this->isCentral($user) && $ids !== null && $ids->contains((int) $transfer->to_warehouse_id);

        if (! $allowed) {
            throw ValidationException::withMessages([
                'transfer' => ['Receipt is confirmed by the receiving warehouse.'],
            ]);
        }
    }

    private function assertCentral(User $user): void
    {
        if (! $this->isCentral($user)) {
            abort(403);
        }
    }

    private function assertVisible(User $user, StockTransfer $transfer): void
    {
        $ids = $this->branches->assignedWarehouseIds($user);
        if ($ids === null) {
            return;
        }

        $visible = $ids->contains((int) $transfer->from_warehouse_id) || $ids->contains((int) $transfer->to_warehouse_id);
        if (! $visible) {
            abort(404);
        }
    }

    private function assertStatus(StockTransfer $transfer, string $expected, string $message): void
    {
        if ($transfer->status !== $expected) {
            throw ValidationException::withMessages([
                'transfer' => [$message],
            ]);
        }
    }

    private function assertStaff(User $user): void
    {
        $role = AdminAccess::normalizedRole($user);
        $allowed = in_array($role, ['super_admin', 'admin', 'operations', 'warehouse'], true);

        if (! $allowed || ! AdminAccess::isStaff($user)) {
            abort(403);
        }
    }

    private function isCentral(User $user): bool
    {
        return AdminAccess::isStaff($user)
            && (AdminAccess::isAdmin($user) || AdminAccess::normalizedRole($user) === 'operations');
    }

    /**
     * @param  list<array{id: int, quantity_dispatched: int}>|null  $lines
     * @return array<int, int>
     */
    private function dispatchQuantities(StockTransfer $transfer, ?array $lines): array
    {
        if ($lines === null) {
            return $transfer->items->mapWithKeys(fn (StockTransferItem $item) => [
                $item->id => (int) $item->quantity_requested,
            ])->all();
        }

        return $this->mappedQuantities($transfer, $lines, 'quantity_dispatched', 'quantity_requested');
    }

    /**
     * @param  list<array{id: int, quantity_received: int, discrepancy_reason?: string|null}>  $lines
     * @return array<int, array{quantity: int, reason: ?string}>
     */
    private function receiptQuantities(StockTransfer $transfer, array $lines): array
    {
        $mapped = [];
        foreach ($lines as $line) {
            $mapped[(int) ($line['id'] ?? 0)] = $line;
        }

        if (count($mapped) !== $transfer->items->count()) {
            throw ValidationException::withMessages([
                'items' => ['Confirm a received quantity for every line.'],
            ]);
        }

        $quantities = [];
        foreach ($transfer->items as $item) {
            if (! isset($mapped[$item->id])) {
                throw ValidationException::withMessages([
                    'items' => ['Confirm a received quantity for every line.'],
                ]);
            }

            $quantity = (int) ($mapped[$item->id]['quantity_received'] ?? -1);
            if ($quantity < 0 || $quantity > (int) $item->quantity_dispatched) {
                throw ValidationException::withMessages([
                    'items' => ['Received quantity cannot be higher than the quantity dispatched.'],
                ]);
            }

            $quantities[$item->id] = [
                'quantity' => $quantity,
                'reason' => $mapped[$item->id]['discrepancy_reason'] ?? null,
            ];
        }

        return $quantities;
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return array<int, int>
     */
    private function mappedQuantities(StockTransfer $transfer, array $lines, string $field, string $ceiling): array
    {
        $mapped = [];
        foreach ($lines as $line) {
            $mapped[(int) ($line['id'] ?? 0)] = $line;
        }

        if (count($mapped) !== $transfer->items->count()) {
            throw ValidationException::withMessages([
                'items' => ['Include every transfer line.'],
            ]);
        }

        $quantities = [];
        foreach ($transfer->items as $item) {
            if (! isset($mapped[$item->id])) {
                throw ValidationException::withMessages([
                    'items' => ['Include every transfer line.'],
                ]);
            }

            $quantity = (int) ($mapped[$item->id][$field] ?? -1);
            $max = (int) $item->{$ceiling};
            if ($quantity < 0 || $quantity > $max) {
                throw ValidationException::withMessages([
                    'items' => ['Dispatched quantity cannot be higher than the quantity requested.'],
                ]);
            }
            $quantities[$item->id] = $quantity;
        }

        return $quantities;
    }

    /**
     * @param  Collection<int, int|string>  $variantIds
     */
    private function ensureInventory(int $warehouseId, Collection $variantIds): void
    {
        foreach ($variantIds->map(fn ($id) => (int) $id)->unique()->sort() as $variantId) {
            Inventory::query()->firstOrCreate(
                ['warehouse_id' => $warehouseId, 'wine_variant_id' => $variantId],
                ['quantity' => 0, 'quantity_reserved' => 0],
            );
        }
    }

    /**
     * @param  Collection<int, int|string>  $variantIds
     * @return Collection<int, Inventory>
     */
    private function lockInventory(int $warehouseId, Collection $variantIds): Collection
    {
        return Inventory::query()
            ->where('warehouse_id', $warehouseId)
            ->whereIn('wine_variant_id', $variantIds->map(fn ($id) => (int) $id)->unique()->sort()->values())
            ->orderBy('wine_variant_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('wine_variant_id');
    }

    private function movement(StockTransfer $transfer, int $warehouseId, int $variantId, int $quantity, User $user, string $note): void
    {
        StockMovement::query()->create([
            'warehouse_id' => $warehouseId,
            'wine_variant_id' => $variantId,
            'type' => 'transfer',
            'quantity' => $quantity,
            'reference_type' => StockTransfer::class,
            'reference_id' => $transfer->id,
            'created_by' => $user->id,
            'notes' => $note,
        ]);
    }

    private function event(StockTransfer $transfer, string $action, ?string $from, string $to, User $user, ?string $notes = null): void
    {
        StockTransferEvent::query()->create([
            'stock_transfer_id' => $transfer->id,
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => $user->id,
            'notes' => $notes,
        ]);
    }

    private function numberFor(int $id): string
    {
        return 'TRF-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }
}
