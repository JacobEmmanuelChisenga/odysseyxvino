<?php

namespace App\Http\Controllers\Api\V1\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Resources\DeliveryResource;
use App\Http\Resources\OrderResource;
use App\Services\Commerce\OrderCancellationService;
use App\Services\Commerce\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly OrderCancellationService $cancellations,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return OrderResource::collection(
            $this->orders->listForUser($request->user(), (int) $request->integer('per_page', 15))
        );
    }

    public function show(Request $request, int $order): OrderResource
    {
        return new OrderResource($this->orders->findForUser($request->user(), $order));
    }

    public function delivery(Request $request, int $order): JsonResponse
    {
        $delivery = $this->orders->deliveryForUser($request->user(), $order);

        if (! $delivery) {
            return response()->json(['message' => 'No delivery record yet.', 'delivery' => null], 404);
        }

        return response()->json([
            'delivery' => new DeliveryResource($delivery),
        ]);
    }

    public function cancel(Request $request, int $order): JsonResponse
    {
        $model = $this->orders->findForUser($request->user(), $order);
        $cancelled = $this->cancellations->cancelByCustomer($request->user(), $model);

        $message = $cancelled->payment_status === 'refunded'
            ? 'Order cancelled and your payment will be refunded to your mobile money wallet.'
            : 'Order cancelled.';

        return response()->json([
            'message' => $message,
            'order' => new OrderResource($cancelled),
        ]);
    }
}
