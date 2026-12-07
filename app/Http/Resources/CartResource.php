<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Cart */
class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $items = $this->whenLoaded('items', fn () => $this->items, collect());
        $subtotal = $items->sum(fn ($item) => (float) $item->price * (int) $item->quantity);

        return [
            'id' => $this->id,
            'status' => $this->status,
            'currency' => config('wine.currency', 'ZMW'),
            'item_count' => $items->sum('quantity'),
            'subtotal' => round((float) $subtotal, 2),
            'items' => CartItemResource::collection($items),
            'updated_at' => optional($this->updated_at)?->toIso8601String(),
        ];
    }
}
