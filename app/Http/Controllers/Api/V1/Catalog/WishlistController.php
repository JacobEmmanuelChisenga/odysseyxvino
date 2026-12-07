<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\WineResource;
use App\Services\Catalog\WishlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WishlistController extends Controller
{
    public function __construct(
        private readonly WishlistService $wishlistService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $wines = $this->wishlistService->listForUser($request->user());

        return WineResource::collection($wines);
    }

    public function store(Request $request, int $wine): JsonResponse
    {
        $this->wishlistService->add($request->user(), $wine);

        return response()->json([
            'message' => 'Wine added to wishlist.',
        ], 201);
    }

    public function destroy(Request $request, int $wine): JsonResponse
    {
        $this->wishlistService->remove($request->user(), $wine);

        return response()->json([
            'message' => 'Wine removed from wishlist.',
        ]);
    }
}
