<?php

namespace App\Http\Controllers\Api\V1\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Resources\StockTransferResource;
use App\Models\User;
use App\Services\Dispatch\StockTransferService;
use App\Support\AdminAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockTransferController extends Controller
{
    public function __construct(private readonly StockTransferService $transfers) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->assertStaff($request->user());

        return StockTransferResource::collection(
            $this->transfers->queryFor($request->user())
                ->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function show(Request $request, int $transfer): StockTransferResource
    {
        $this->assertStaff($request->user());

        return new StockTransferResource($this->transfers->findFor($request->user(), $transfer));
    }

    public function store(Request $request): JsonResponse
    {
        $this->assertStaff($request->user());
        $data = $request->validate([
            'from_warehouse_id' => ['required', 'integer'],
            'to_warehouse_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.wine_variant_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $transfer = $this->transfers->create(
            $request->user(),
            (int) $data['from_warehouse_id'],
            (int) $data['to_warehouse_id'],
            $data['items'],
            $data['notes'] ?? null,
        );

        return response()->json([
            'message' => 'Transfer draft created.',
            'transfer' => new StockTransferResource($transfer),
        ], 201);
    }

    public function submit(Request $request, int $transfer): JsonResponse
    {
        return $this->act($request, $transfer, fn ($user, $model) => $this->transfers->submit($user, $model));
    }

    public function approve(Request $request, int $transfer): JsonResponse
    {
        return $this->act($request, $transfer, fn ($user, $model) => $this->transfers->approve($user, $model));
    }

    public function dispatch(Request $request, int $transfer): JsonResponse
    {
        $data = $request->validate([
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.id' => ['required_with:items', 'integer'],
            'items.*.quantity_dispatched' => ['required_with:items', 'integer', 'min:0'],
        ]);

        return $this->act(
            $request,
            $transfer,
            fn ($user, $model) => $this->transfers->dispatch($user, $model, $data['items'] ?? null),
        );
    }

    public function receive(Request $request, int $transfer): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.quantity_received' => ['required', 'integer', 'min:0'],
            'items.*.discrepancy_reason' => ['nullable', 'in:missing,damaged'],
        ]);

        return $this->act(
            $request,
            $transfer,
            fn ($user, $model) => $this->transfers->receive($user, $model, $data['items']),
        );
    }

    public function cancel(Request $request, int $transfer): JsonResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string'],
        ]);

        return $this->act(
            $request,
            $transfer,
            fn ($user, $model) => $this->transfers->cancel($user, $model, $data['notes'] ?? null),
        );
    }

    private function act(Request $request, int $transfer, callable $action): JsonResponse
    {
        $this->assertStaff($request->user());
        $model = $this->transfers->findFor($request->user(), $transfer);
        $updated = $action($request->user(), $model);

        return response()->json([
            'message' => 'Transfer updated.',
            'transfer' => new StockTransferResource($updated),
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
