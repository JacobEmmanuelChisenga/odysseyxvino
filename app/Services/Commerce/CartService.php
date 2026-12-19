<?php

namespace App\Services\Commerce;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use App\Models\WineVariant;
use App\Services\Dispatch\BranchInventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function __construct(
        private readonly BranchInventoryService $inventory,
    ) {}

    public function getOrCreateActiveCart(User $user): Cart
    {
        return Cart::query()->firstOrCreate(
            ['user_id' => $user->id, 'status' => 'active'],
            ['status' => 'active'],
        );
    }

    public function getCart(User $user): Cart
    {
        $cart = $this->getOrCreateActiveCart($user);

        return $cart->fresh(['items.wineVariant.wine.images']) ?? $cart->load(['items.wineVariant.wine.images']);
    }

    public function addItem(User $user, int $variantId, int $quantity): Cart
    {
        return DB::transaction(function () use ($user, $variantId, $quantity) {
            $cart = $this->getOrCreateActiveCart($user);
            $variant = $this->resolveSellableVariant($variantId);

            $this->assertStock($variant, $quantity);

            $item = $cart->items()->where('wine_variant_id', $variant->id)->first();

            if ($item) {
                $newQty = $item->quantity + $quantity;
                $this->assertStock($variant, $newQty);
                $item->update([
                    'quantity' => $newQty,
                    'price' => $variant->selling_price,
                ]);
            } else {
                $cart->items()->create([
                    'wine_variant_id' => $variant->id,
                    'quantity' => $quantity,
                    'price' => $variant->selling_price,
                ]);
            }

            return $this->getCart($user);
        });
    }

    public function updateItem(User $user, CartItem $item, int $quantity): Cart
    {
        return DB::transaction(function () use ($user, $item, $quantity) {
            $this->assertOwnedItem($user, $item);

            if ($quantity <= 0) {
                $item->delete();

                return $this->getCart($user);
            }

            $variant = $this->resolveSellableVariant($item->wine_variant_id);
            $this->assertStock($variant, $quantity);

            $item->update([
                'quantity' => $quantity,
                'price' => $variant->selling_price,
            ]);

            return $this->getCart($user);
        });
    }

    public function removeItem(User $user, CartItem $item): Cart
    {
        $this->assertOwnedItem($user, $item);
        $item->delete();

        return $this->getCart($user);
    }

    public function clear(User $user): Cart
    {
        $cart = $this->getOrCreateActiveCart($user);
        $cart->items()->delete();

        return $this->getCart($user);
    }

    private function resolveSellableVariant(int $variantId): WineVariant
    {
        $variant = WineVariant::query()->with('wine')->findOrFail($variantId);

        if (! $variant->status || ! $variant->wine?->status) {
            throw ValidationException::withMessages([
                'wine_variant_id' => ['This wine variant is not available.'],
            ]);
        }

        return $variant;
    }

    private function assertStock(WineVariant $variant, int $quantity): void
    {
        $available = $this->inventory->totalAvailable($variant->id);
        if ($quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => ["Only {$available} units available in stock."],
            ]);
        }
    }

    private function assertOwnedItem(User $user, CartItem $item): void
    {
        $cart = $item->cart;

        if (
            ! $cart
            || (int) $cart->user_id !== (int) $user->id
            || $cart->status !== 'active'
        ) {
            throw ValidationException::withMessages([
                'cart_item' => ['Cart item not found in your active cart.'],
            ]);
        }
    }
}
