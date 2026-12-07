<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\CartItem */
class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $variant = $this->whenLoaded('wineVariant', fn () => $this->wineVariant);

        return [
            'id' => $this->id,
            'quantity' => (int) $this->quantity,
            'unit_price' => (float) $this->price,
            'line_total' => round((float) $this->price * (int) $this->quantity, 2),
            'currency' => config('wine.currency', 'ZMW'),
            'variant' => $variant ? [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'volume_ml' => $variant->volume_ml,
                'selling_price' => (float) $variant->selling_price,
                'stock_quantity' => (int) $variant->stock_quantity,
                'wine' => $variant->relationLoaded('wine') ? [
                    'id' => $variant->wine?->id,
                    'name' => $variant->wine?->name,
                    'image_path' => $variant->wine?->relationLoaded('images')
                        ? ($variant->wine?->images->firstWhere('is_primary', true) ?? $variant->wine?->images->first())?->image_path
                        : null,
                ] : null,
            ] : null,
        ];
    }
}
