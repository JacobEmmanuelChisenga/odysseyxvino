<?php

namespace App\Http\Controllers\Api\V1\Payments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payments\RequestCollectionRequest;
use App\Http\Requests\Payments\ResolveMockCollectionRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\Payments\PaymentCollectionService;
use App\Support\LencoWebhookSignature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CollectionController extends Controller
{
    public function __construct(
        private readonly PaymentCollectionService $collections,
    ) {}

    public function request(RequestCollectionRequest $request): JsonResponse
    {
        $payment = $this->collections->requestCollection(
            $request->validated(),
            $request->user(),
        );

        return response()->json([
            'message' => 'Mobile money collection started. Approve the prompt on your phone.',
            'payment' => new PaymentResource($payment),
        ], 201);
    }

    public function status(Request $request, string $reference): PaymentResource
    {
        $payment = $this->findPayment($reference, $request);
        $payment = $this->collections->refreshStatus($payment);

        return new PaymentResource($payment);
    }

    public function resolveMock(ResolveMockCollectionRequest $request, string $reference): JsonResponse
    {
        $payment = $this->findPayment($reference, $request);
        $payment = $this->collections->resolveMock($payment, $request->validated('result'));

        return response()->json([
            'message' => 'Mock payment resolved.',
            'payment' => new PaymentResource($payment),
        ]);
    }

    public function lencoWebhook(Request $request): JsonResponse
    {
        $raw = $request->getContent();
        $signature = $request->header('X-Lenco-Signature');
        $token = (string) config('lenco.secret_key');

        if (! LencoWebhookSignature::verify($raw, $signature, $token)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = json_decode($raw, true) ?? [];
        $payment = $this->collections->handleWebhook($payload);

        return response()->json([
            'message' => $payment ? 'Webhook processed.' : 'Webhook ignored.',
        ]);
    }

    private function findPayment(string $reference, Request $request): Payment
    {
        $query = Payment::query()
            ->where(function ($builder) use ($reference) {
                $builder->where('transaction_reference', $reference);

                if (Str::isUuid($reference)) {
                    $builder->orWhere('external_id', $reference);
                }
            });

        if ($request->user()) {
            $query->where(function ($builder) use ($request) {
                $builder->where('user_id', $request->user()->id)
                    ->orWhereNull('user_id');
            });
        }

        return $query->firstOrFail();
    }
}