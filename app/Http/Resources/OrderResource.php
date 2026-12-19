<?php

namespace App\Http\Resources;

use App\Services\Commerce\OrderCancellationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'subtotal' => (float) $this->subtotal,
            'discount' => (float) $this->discount,
            'delivery_fee' => (float) $this->delivery_fee,
            'vat_amount' => (float) $this->vat_amount,
            'total_amount' => (float) $this->total_amount,
            'currency' => config('wine.currency', 'ZMW'),
            'payment_status' => $this->payment_status,
            'order_status' => $this->order_status,
            'status_events' => $this->whenLoaded('statusEvents', fn () => $this->statusEvents->map(fn ($event) => [
                'from_status' => $event->from_status,
                'to_status' => $event->to_status,
                'user' => $event->relationLoaded('user') && $event->user ? [
                    'id' => $event->user->id,
                    'name' => $event->user->name,
                ] : null,
                'created_at' => optional($event->created_at)?->toIso8601String(),
            ])->values()),
            'can_cancel' => app(OrderCancellationService::class)->customerMayCancel($this->resource),
            'delivery_address' => $this->delivery_address,
            'delivery_latitude' => $this->delivery_latitude !== null ? (float) $this->delivery_latitude : null,
            'delivery_longitude' => $this->delivery_longitude !== null ? (float) $this->delivery_longitude : null,
            'delivery_zone_name' => $this->delivery_zone_name,
            'warehouse' => $this->whenLoaded('warehouse', fn () => $this->warehouse ? [
                'id' => $this->warehouse->id,
                'name' => $this->warehouse->name,
                'code' => $this->warehouse->code,
            ] : null),
            'delivery_area' => $this->delivery_area,
            'delivery_date' => optional($this->delivery_date)?->toDateString(),
            'delivery_notes' => $this->delivery_notes,
            'delivery_zone' => $this->whenLoaded('deliveryZone', fn () => $this->deliveryZone ? [
                'id' => $this->deliveryZone->id,
                'name' => $this->deliveryZone->name,
                'delivery_fee' => (float) $this->delivery_fee,
            ] : null),
            'delivery_time_slot' => $this->whenLoaded('deliveryTimeSlot', fn () => $this->deliveryTimeSlot ? [
                'id' => $this->deliveryTimeSlot->id,
                'label' => $this->deliveryTimeSlot->label,
            ] : null),
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(fn ($item) => [
                    'id' => $item->id,
                    'quantity' => (int) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'subtotal' => (float) $item->subtotal,
                    'variant' => $item->relationLoaded('wineVariant') ? [
                        'id' => $item->wineVariant?->id,
                        'sku' => $item->wineVariant?->sku,
                        'volume_ml' => $item->wineVariant?->volume_ml,
                        'wine' => $item->wineVariant?->relationLoaded('wine') ? [
                            'id' => $item->wineVariant->wine?->id,
                            'name' => $item->wineVariant->wine?->name,
                        ] : null,
                    ] : null,
                ])->values();
            }),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'delivery' => $this->whenLoaded('deliveries', function () {
                $delivery = $this->deliveries->sortByDesc('id')->first();

                return $delivery ? new DeliveryResource($delivery) : null;
            }),
            'created_at' => optional($this->created_at)?->toIso8601String(),
        ];
    }
}
