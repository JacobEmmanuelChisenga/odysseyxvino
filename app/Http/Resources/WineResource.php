<?php

namespace App\Http\Resources;

use App\Support\WineImageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Wine */
class WineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $totalStock = (int) ($this->total_stock ?? $this->variants->sum('stock_quantity'));
        $priceFrom = $this->price_from ?? $this->variants->min('selling_price');
        $priceTo = $this->price_to ?? $this->variants->max('selling_price');
        $averageRating = $this->average_rating !== null
            ? round((float) $this->average_rating, 2)
            : null;

        $primaryImage = $this->whenLoaded('images', function () {
            return $this->images->firstWhere('is_primary', true) ?? $this->images->first();
        });

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'alcohol_percentage' => $this->alcohol_percentage,
            'body' => $this->body,
            'sweetness' => $this->sweetness,
            'tasting_notes' => $this->tasting_notes,
            'food_pairing' => $this->food_pairing,
            'is_featured' => (bool) $this->is_featured,
            'status' => (bool) $this->status,
            'currency' => config('wine.currency', 'ZMW'),
            'price_from' => $priceFrom !== null ? (float) $priceFrom : null,
            'price_to' => $priceTo !== null ? (float) $priceTo : null,
            'total_stock' => $totalStock,
            'in_stock' => $totalStock > 0,
            'average_rating' => $averageRating,
            'reviews_count' => (int) ($this->reviews_count ?? 0),
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category?->id,
                'name' => $this->category?->name,
            ]),
            'brand' => $this->whenLoaded('brand', fn () => [
                'id' => $this->brand?->id,
                'name' => $this->brand?->name,
            ]),
            'region' => $this->whenLoaded('region', fn () => [
                'id' => $this->region?->id,
                'name' => $this->region?->name,
            ]),
            'primary_image' => [
                'id' => $primaryImage?->id,
                'image_path' => $primaryImage?->image_path,
                'url' => WineImageUrl::forWine($this->resource),
                'is_primary' => (bool) ($primaryImage?->is_primary ?? false),
            ],
            'images' => $this->whenLoaded('images', function () {
                return $this->images->map(fn ($image) => [
                    'id' => $image->id,
                    'image_path' => $image->image_path,
                    'url' => WineImageUrl::resolve($image->image_path, $this->name)
                        ?? WineImageUrl::placeholder($this->name),
                    'is_primary' => (bool) $image->is_primary,
                    'sort_order' => $image->sort_order,
                ])->values();
            }),
            'variants' => $this->whenLoaded('variants', function () {
                return $this->variants->map(fn ($variant) => [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'vintage' => $variant->vintage,
                    'volume_ml' => $variant->volume_ml,
                    'packaging_type' => $variant->packaging_type,
                    'selling_price' => (float) $variant->selling_price,
                    'currency' => config('wine.currency', 'ZMW'),
                    'stock_quantity' => (int) $variant->stock_quantity,
                    'in_stock' => $variant->isInStock(),
                    'status' => (bool) $variant->status,
                ])->values();
            }),
            'reviews' => $this->whenLoaded('reviews', function () {
                return $this->reviews->map(fn ($review) => [
                    'id' => $review->id,
                    'rating' => (int) $review->rating,
                    'comment' => $review->comment,
                    'created_at' => optional($review->created_at)?->toIso8601String(),
                ])->values();
            }),
        ];
    }
}
