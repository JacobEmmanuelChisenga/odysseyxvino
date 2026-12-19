<?php

namespace App\Http\Controllers\Api\V1\Commerce;

use App\Http\Controllers\Controller;
use App\Services\Commerce\CartService;
use App\Services\Dispatch\BranchAllocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DeliveryEstimateController extends Controller
{
    public function store(
        Request $request,
        CartService $carts,
        BranchAllocationService $allocation,
    ): JsonResponse {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $cart = $carts->getCart($request->user());
        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => ['Your cart is empty.'],
            ]);
        }

        $lines = $cart->items->map(fn ($item) => [
            'wine_variant_id' => (int) $item->wine_variant_id,
            'quantity' => (int) $item->quantity,
            'label' => $item->wineVariant?->label ?? 'item',
        ])->all();

        $assigned = $allocation->findEligible(
            (float) $data['latitude'],
            (float) $data['longitude'],
            $lines,
        );

        if (! $assigned) {
            return response()->json([
                'available' => false,
                'message' => 'We cannot deliver this order to that location. No branch can fulfil the full cart there.',
                'currency' => config('wine.currency', 'ZMW'),
            ]);
        }

        return response()->json([
            'available' => true,
            'branch' => [
                'id' => $assigned['warehouse']->id,
                'name' => $assigned['warehouse']->name,
                'code' => $assigned['warehouse']->code,
            ],
            'delivery' => [
                'zone' => $assigned['zone']->name,
                'zone_id' => $assigned['zone']->id,
                'distance_km' => round($assigned['distance_km'], 2),
                'fee' => (float) $assigned['zone']->delivery_fee,
            ],
            'currency' => config('wine.currency', 'ZMW'),
        ]);
    }
}
