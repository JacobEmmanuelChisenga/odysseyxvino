<?php

namespace App\Http\Controllers\Api\V1\Customers;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Services\Customers\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return NotificationResource::collection(
            $this->notifications->list($request->user(), (int) $request->integer('per_page', 20))
        );
    }

    public function markRead(Request $request, string $notification): JsonResponse
    {
        $row = $this->notifications->markRead($request->user(), $notification);

        return response()->json([
            'message' => 'Notification marked as read.',
            'notification' => new NotificationResource($row),
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $count = $this->notifications->markAllRead($request->user());

        return response()->json([
            'message' => 'All notifications marked as read.',
            'count' => $count,
        ]);
    }
}
