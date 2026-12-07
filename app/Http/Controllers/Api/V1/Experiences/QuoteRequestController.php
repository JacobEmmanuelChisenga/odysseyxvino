<?php

namespace App\Http\Controllers\Api\V1\Experiences;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuoteRequestResource;
use App\Models\Package;
use App\Services\Experiences\QuoteRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuoteRequestController extends Controller
{
    public function store(Request $request, int $package, QuoteRequestService $quotes): JsonResponse
    {
        $record = Package::query()
            ->where('status', 'active')
            ->whereKey($package)
            ->firstOrFail();

        $validated = $request->validate([
            'guests' => ['nullable', 'integer', 'min:1'],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
            'location' => ['nullable', 'string', 'max:255'],
            'budget_range' => ['nullable', 'string', 'max:120'],
            'requirements' => ['nullable', 'string', 'max:2000'],
        ]);

        $quoteRequest = $quotes->create($request->user(), $record, $validated);

        return response()->json([
            'message' => 'Your quote request has been submitted. Our team will contact you shortly.',
            'quote_request' => new QuoteRequestResource($quoteRequest),
        ], 201);
    }
}
