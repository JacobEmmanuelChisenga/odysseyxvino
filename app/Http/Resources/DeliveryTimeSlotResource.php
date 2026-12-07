<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\DeliveryTimeSlot */
class DeliveryTimeSlotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'sort_order' => (int) $this->sort_order,
        ];
    }
}
