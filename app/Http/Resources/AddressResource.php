<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Address */
class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'province' => $this->province,
            'city' => $this->city,
            'area' => $this->area,
            'address_line' => $this->address_line,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'place_id' => $this->place_id,
            'formatted_address' => $this->formatted_address,
            'landmark' => $this->landmark,
            'delivery_instructions' => $this->delivery_instructions,
            'is_default' => (bool) $this->is_default,
            'created_at' => optional($this->created_at)?->toIso8601String(),
        ];
    }
}
