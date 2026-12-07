<?php

namespace App\Http\Controllers\Api\V1\Experiences;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExperienceBookingResource;
use App\Models\ExperienceBooking;
use App\Models\Package;
use App\Services\Experiences\ExperienceBookingCancellationService;
use App\Services\Experiences\ExperienceBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExperienceBookingController extends Controller
{
    public function __construct(
        private readonly ExperienceBookingCancellationService $cancellations,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $bookings = ExperienceBooking::query()
            ->with(['chef', 'menu', 'addons'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate((int) $request->integer('per_page', 15));

        return ExperienceBookingResource::collection($bookings);
    }

    public function show(Request $request, int $booking): ExperienceBookingResource
    {
        $record = ExperienceBooking::query()
            ->with(['chef', 'menu', 'addons', 'address'])
            ->where('user_id', $request->user()->id)
            ->whereKey($booking)
            ->firstOrFail();

        return new ExperienceBookingResource($record);
    }

    public function store(Request $request, int $package, ExperienceBookingService $bookings): JsonResponse
    {
        $record = Package::query()
            ->where('status', 'active')
            ->whereKey($package)
            ->firstOrFail();

        $booking = $bookings->create($request->user(), $record, $request->all());

        return response()->json([
            'message' => 'Experience booking created. Proceed to payment.',
            'booking' => new ExperienceBookingResource($booking),
        ], 201);
    }

    public function cancel(Request $request, int $booking): JsonResponse
    {
        $record = ExperienceBooking::query()
            ->where('user_id', $request->user()->id)
            ->whereKey($booking)
            ->firstOrFail();

        $cancelled = $this->cancellations->cancelByCustomer($request->user(), $record);

        $message = $cancelled->payment_status === 'refunded'
            ? 'Booking cancelled and your payment will be refunded. You can book this experience again anytime.'
            : 'Experience booking cancelled. You can book again anytime.';

        return response()->json([
            'message' => $message,
            'booking' => new ExperienceBookingResource($cancelled),
        ]);
    }
}
