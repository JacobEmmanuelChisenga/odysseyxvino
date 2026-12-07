<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Promotion */
class PromotionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'value' => (float) $this->value,
            'start_date' => optional($this->start_date)?->toDateString(),
            'end_date' => optional($this->end_date)?->toDateString(),
            'status' => (bool) $this->status,
            'wines' => $this->whenLoaded('products', function () {
                return $this->products->map(fn ($row) => [
                    'id' => $row->wine_id,
                    'name' => $row->relationLoaded('wine') ? $row->wine?->name : null,
                ])->values();
            }),
        ];
    }
}
