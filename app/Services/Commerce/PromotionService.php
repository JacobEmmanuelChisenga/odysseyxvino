<?php

namespace App\Services\Commerce;

use App\Models\Promotion;
use App\Models\WineVariant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class PromotionService
{
    public function listActive(): Collection
    {
        $today = Carbon::today()->toDateString();

        return Promotion::query()
            ->with('products.wine')
            ->where('status', true)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderBy('name')
            ->get();
    }

    public function resolveActive(?int $promotionId): ?Promotion
    {
        if (! $promotionId) {
            return null;
        }

        $today = Carbon::today()->toDateString();

        $promotion = Promotion::query()
            ->with('products')
            ->whereKey($promotionId)
            ->where('status', true)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->first();

        if (! $promotion) {
            throw ValidationException::withMessages([
                'promotion_id' => ['This promotion is not available.'],
            ]);
        }

        return $promotion;
    }

    /**
     * @param  Collection<int, \App\Models\CartItem>|iterable  $items
     */
    public function calculateDiscount(?Promotion $promotion, iterable $items): float
    {
        if (! $promotion) {
            return 0.0;
        }

        $eligibleWineIds = $promotion->products->pluck('wine_id')->filter()->all();
        $eligibleSubtotal = 0.0;

        foreach ($items as $item) {
            /** @var WineVariant|null $variant */
            $variant = $item->wineVariant ?? null;
            $wineId = $variant?->wine_id;
            $lineTotal = (float) $item->price * (int) $item->quantity;

            if ($eligibleWineIds === [] || ($wineId && in_array($wineId, $eligibleWineIds, true))) {
                $eligibleSubtotal += $lineTotal;
            }
        }

        if ($eligibleSubtotal <= 0) {
            return 0.0;
        }

        $discount = $promotion->type === 'percentage'
            ? $eligibleSubtotal * ((float) $promotion->value / 100)
            : (float) $promotion->value;

        return round(min($discount, $eligibleSubtotal), 2);
    }
}
