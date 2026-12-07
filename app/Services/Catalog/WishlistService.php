<?php

namespace App\Services\Catalog;

use App\Models\User;
use App\Models\Wine;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class WishlistService
{
    public function listForUser(User $user): Collection
    {
        $wishlist = $this->getOrCreateWishlist($user);

        return Wine::query()
            ->active()
            ->withCatalogAggregates()
            ->with([
                'category:id,name',
                'brand:id,name',
                'region:id,name',
                'images',
            ])
            ->whereIn('id', $wishlist->items()->pluck('wine_id'))
            ->latest('wines.id')
            ->get();
    }

    public function add(User $user, int $wineId): WishlistItem
    {
        $wine = Wine::query()->active()->findOrFail($wineId);
        $wishlist = $this->getOrCreateWishlist($user);

        $existing = WishlistItem::query()
            ->where('wishlist_id', $wishlist->id)
            ->where('wine_id', $wine->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        return WishlistItem::query()->create([
            'wishlist_id' => $wishlist->id,
            'wine_id' => $wine->id,
        ]);
    }

    public function remove(User $user, int $wineId): void
    {
        $wishlist = Wishlist::query()->where('user_id', $user->id)->first();

        if (! $wishlist) {
            throw ValidationException::withMessages([
                'wine_id' => ['Wine is not on your wishlist.'],
            ]);
        }

        $deleted = WishlistItem::query()
            ->where('wishlist_id', $wishlist->id)
            ->where('wine_id', $wineId)
            ->delete();

        if ($deleted === 0) {
            throw ValidationException::withMessages([
                'wine_id' => ['Wine is not on your wishlist.'],
            ]);
        }
    }

    private function getOrCreateWishlist(User $user): Wishlist
    {
        return Wishlist::query()->firstOrCreate(['user_id' => $user->id]);
    }
}
