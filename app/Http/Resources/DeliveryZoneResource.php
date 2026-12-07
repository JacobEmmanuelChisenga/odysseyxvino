<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\DeliveryZone */
class DeliveryZoneResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'delivery_fee' => (float) $this->delivery_fee,
            'currency' => config('wine.currency', 'ZMW'),
            'status' => (bool) $this->status,
            'areas' => $this->areas ?? [],
            'estimated_delivery_minutes_min' => $this->estimated_delivery_minutes_min,
            'estimated_delivery_minutes_max' => $this->estimated_delivery_minutes_max,
        ];
    }
}
