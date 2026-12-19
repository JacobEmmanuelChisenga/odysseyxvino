<?php

namespace App\Http\Controllers\Api\V1\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\User;
use App\Services\Dispatch\BranchOrderService;
use App\Support\AdminAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BranchOrderController extends Controller
{
    public function __construct(private readonly BranchOrderService $orders) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->assertStaff($request->user());

        return OrderResource::collection(
            $this->orders->queryFor($request->user())
                ->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function show(Request $request, int $order): OrderResource
    {
        $this->assertStaff($request->user());

        return new OrderResource($this->orders->findFor($request->user(), $order));
    }

    public function confirm(Request $request, int $order): JsonResponse
    {
        return $this->move($request, $order, 'confirmed');
    }

    public function process(Request $request, int $order): JsonResponse
    {
        return $this->move($request, $order, 'processing');
    }

    public function pack(Request $request, int $order): JsonResponse
    {
        return $this->move($request, $order, 'packed');
    }

    public function dispatch(Request $request, int $order): JsonResponse
    {
        return $this->move($request, $order, 'dispatched');
    }

    private function move(Request $request, int $order, string $to): JsonResponse
    {
        $this->assertStaff($request->user());
        $model = $this->orders->findFor($request->user(), $order);
        $updated = $this->orders->transition($request->user(), $model, $to);

        return response()->json([
            'message' => 'Order updated.',
            'order' => new OrderResource($updated),
        ]);
    }

    private function assertStaff(?User $user): void
    {
        $role = AdminAccess::normalizedRole($user);
        $allowed = in_array($role, ['super_admin', 'admin', 'operations', 'warehouse'], true);

        if (! $allowed || ! AdminAccess::isStaff($user)) {
            abort(403);
        }
    }
}
