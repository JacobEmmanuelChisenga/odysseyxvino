<?php

namespace App\Http\Controllers\Api\V1\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Requests\Commerce\AddCartItemRequest;
use App\Http\Requests\Commerce\UpdateCartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\CartItem;
use App\Services\Commerce\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $carts) {}

    public function show(Request $request): CartResource
    {
        return new CartResource($this->carts->getCart($request->user()));
    }

    public function storeItem(AddCartItemRequest $request): JsonResponse
    {
        $cart = $this->carts->addItem(
            $request->user(),
            (int) $request->validated('wine_variant_id'),
            (int) $request->validated('quantity'),
        );

        return response()->json([
            'message' => 'Item added to cart.',
            'cart' => new CartResource($cart),
        ], 201);
    }

    public function updateItem(UpdateCartItemRequest $request, CartItem $cartItem): JsonResponse
    {
        $cart = $this->carts->updateItem(
            $request->user(),
            $cartItem,
            (int) $request->validated('quantity'),
        );

        return response()->json([
            'message' => 'Cart item updated.',
            'cart' => new CartResource($cart),
        ]);
    }

    public function destroyItem(Request $request, CartItem $cartItem): JsonResponse
    {
        $cart = $this->carts->removeItem($request->user(), $cartItem);

        return response()->json([
            'message' => 'Item removed from cart.',
            'cart' => new CartResource($cart),
        ]);
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->carts->clear($request->user());

        return response()->json([
            'message' => 'Cart cleared.',
            'cart' => new CartResource($cart),
        ]);
    }
}
