<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\UpsertReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Services\Catalog\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(Request $request, int $wine): AnonymousResourceCollection
    {
        return ReviewResource::collection(
            $this->reviews->listForWine($wine, (int) $request->integer('per_page', 15))
        );
    }

    public function upsert(UpsertReviewRequest $request, int $wine): JsonResponse
    {
        $review = $this->reviews->upsert($request->user(), $wine, $request->validated());

        return response()->json([
            'message' => 'Review saved.',
            'review' => new ReviewResource($review),
        ]);
    }

    public function destroy(Request $request, int $wine): JsonResponse
    {
        $this->reviews->delete($request->user(), $wine);

        return response()->json(['message' => 'Review deleted.']);
    }
}
