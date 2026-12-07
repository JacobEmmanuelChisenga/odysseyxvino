<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Delivery */
class DeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'status' => $this->status,
            'assigned_at' => optional($this->assigned_at)?->toIso8601String(),
            'picked_up_at' => optional($this->picked_up_at)?->toIso8601String(),
            'out_for_delivery_at' => optional($this->out_for_delivery_at)?->toIso8601String(),
            'delivered_at' => optional($this->delivered_at)?->toIso8601String(),
            'delivery_date' => optional($this->delivery_date)?->toDateString(),
            'delivery_address' => $this->delivery_address,
            'delivery_notes' => $this->delivery_notes,
            'proof_of_delivery' => $this->proof_of_delivery,
            'recipient_name' => $this->recipient_name,
            'recipient_phone' => $this->recipient_phone,
            'failure_reason' => $this->failure_reason,
            'time_slot' => $this->whenLoaded('deliveryTimeSlot', fn () => $this->deliveryTimeSlot ? [
                'id' => $this->deliveryTimeSlot->id,
                'label' => $this->deliveryTimeSlot->label,
            ] : null),
            'driver' => $this->whenLoaded('deliveryDriver', function () {
                $driver = $this->deliveryDriver;
                if (! $driver) {
                    return null;
                }

                return [
                    'id' => $driver->id,
                    'name' => $driver->relationLoaded('user') ? $driver->user?->name : null,
                    'phone' => $driver->relationLoaded('user') ? $driver->user?->phone : null,
                    'vehicle_type' => $driver->vehicle_type,
                    'vehicle_number' => $driver->vehicle_number,
                    'status' => $driver->status,
                ];
            }),
        ];
    }
}
