<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\StockTransfer */
class StockTransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transfer_number' => $this->transfer_number,
            'status' => $this->status,
            'has_discrepancy' => (bool) $this->has_discrepancy,
            'notes' => $this->notes,
            'from_warehouse' => $this->whenLoaded('fromWarehouse', fn () => $this->warehousePayload($this->fromWarehouse)),
            'to_warehouse' => $this->whenLoaded('toWarehouse', fn () => $this->warehousePayload($this->toWarehouse)),
            'initiated_by' => $this->whenLoaded('initiator', fn () => $this->userPayload($this->initiator)),
            'approved_by' => $this->whenLoaded('approver', fn () => $this->userPayload($this->approver)),
            'dispatched_by' => $this->whenLoaded('dispatcher', fn () => $this->userPayload($this->dispatcher)),
            'received_by' => $this->whenLoaded('receiver', fn () => $this->userPayload($this->receiver)),
            'dispatched_at' => optional($this->dispatched_at)?->toIso8601String(),
            'received_at' => optional($this->received_at)?->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'wine_variant_id' => $item->wine_variant_id,
                'wine' => $item->relationLoaded('wineVariant') ? $item->wineVariant?->label : null,
                'quantity_requested' => (int) $item->quantity_requested,
                'quantity_dispatched' => (int) $item->quantity_dispatched,
                'quantity_received' => (int) $item->quantity_received,
                'quantity_in_transit' => $this->status === 'dispatched' ? (int) $item->quantity_dispatched : 0,
                'discrepancy_quantity' => (int) $item->discrepancy_quantity,
                'discrepancy_reason' => $item->discrepancy_reason,
            ])->values()),
            'events' => $this->whenLoaded('events', fn () => $this->events->map(fn ($event) => [
                'action' => $event->action,
                'from_status' => $event->from_status,
                'to_status' => $event->to_status,
                'notes' => $event->notes,
                'user' => $event->relationLoaded('user') && $event->user ? [
                    'id' => $event->user->id,
                    'name' => $event->user->name,
                ] : null,
                'created_at' => optional($event->created_at)?->toIso8601String(),
            ])->values()),
            'created_at' => optional($this->created_at)?->toIso8601String(),
        ];
    }

    private function warehousePayload(?Warehouse $warehouse): ?array
    {
        if (! $warehouse) {
            return null;
        }

        return [
            'id' => $warehouse->id,
            'name' => $warehouse->name,
            'code' => $warehouse->code,
        ];
    }

    private function userPayload(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
        ];
    }
}
