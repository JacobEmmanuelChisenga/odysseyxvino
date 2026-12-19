<?php

namespace App\Services\Payments;

use App\Contracts\Payments\CollectionGateway;
use App\Models\ExperienceBooking;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Dispatch\BranchInventoryService;
use App\Support\Currency;
use App\Services\Payments\Lenco\MockLencoCollectionGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PaymentCollectionService
{
    public function __construct(
        private readonly CollectionGateway $gateway,
        private readonly BranchInventoryService $inventory,
    ) {}

    public function requestCollection(array $data, ?User $user = null): Payment
    {
        $phone = $this->phoneForLenco($data['phone']);
        $method = $data['payment_method'] ?? 'mtn_momo';
        $operator = $this->operatorForMethod($method);

        if (! in_array($method, ['mtn_momo', 'airtel_money'], true)) {
            throw ValidationException::withMessages([
                'payment_method' => ['Unsupported mobile money provider.'],
            ]);
        }

        $order = null;
        $experienceBooking = null;

        if (! empty($data['order_id'])) {
            $order = Order::query()->findOrFail($data['order_id']);

            if ($user && (int) $order->user_id !== (int) $user->id) {
                throw ValidationException::withMessages([
                    'order_id' => ['This order does not belong to the authenticated user.'],
                ]);
            }
        }

        if (! empty($data['experience_booking_id'])) {
            $experienceBooking = ExperienceBooking::query()->findOrFail($data['experience_booking_id']);

            if ($user && (int) $experienceBooking->user_id !== (int) $user->id) {
                throw ValidationException::withMessages([
                    'experience_booking_id' => ['This booking does not belong to the authenticated user.'],
                ]);
            }

            if ($experienceBooking->payment_status === 'paid') {
                throw ValidationException::withMessages([
                    'experience_booking_id' => ['This booking has already been paid.'],
                ]);
            }
        }

        $amount = number_format(
            (float) ($data['amount'] ?? $experienceBooking?->total ?? $order?->total_amount ?? 0),
            2,
            '.',
            '',
        );
        $currency = strtoupper((string) ($data['currency'] ?? config('lenco.currency', Currency::code())));

        if ((float) $amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => ['Amount must be greater than zero.'],
            ]);
        }

        $idempotencyKey = isset($data['idempotency_key']) ? trim((string) $data['idempotency_key']) : null;
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $byKey = Payment::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($byKey) {
                return $byKey->fresh(['order', 'experienceBooking']);
            }
        }

        $reference = 'WD-'.strtoupper(Str::random(10));

        return DB::transaction(function () use ($data, $user, $phone, $amount, $currency, $method, $operator, $order, $experienceBooking, $reference, $idempotencyKey) {
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $byKey = Payment::query()->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($byKey) {
                    return $byKey->fresh(['order', 'experienceBooking']);
                }
            }

            if ($order) {
                $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

                if ($order->payment_status === 'paid') {
                    throw ValidationException::withMessages([
                        'order_id' => ['This order has already been paid.'],
                    ]);
                }

                $reusable = $this->reusablePendingPayment(
                    orderId: $order->id,
                    amount: $amount,
                    method: $method,
                );
                if ($reusable) {
                    return $reusable->fresh(['order', 'experienceBooking']);
                }
            }

            if ($experienceBooking) {
                $experienceBooking = ExperienceBooking::query()->whereKey($experienceBooking->id)->lockForUpdate()->firstOrFail();

                $reusable = $this->reusablePendingPayment(
                    experienceBookingId: $experienceBooking->id,
                    amount: $amount,
                    method: $method,
                );
                if ($reusable) {
                    return $reusable->fresh(['order', 'experienceBooking']);
                }
            }

            $payment = Payment::query()->create([
                'order_id' => $order?->id,
                'experience_booking_id' => $experienceBooking?->id,
                'user_id' => $user?->id ?? $order?->user_id ?? $experienceBooking?->user_id,
                'payment_method' => $method,
                'provider' => 'lenco',
                'phone' => $phone,
                'transaction_reference' => $reference,
                'idempotency_key' => $idempotencyKey ?: null,
                'external_id' => null,
                'amount' => $amount,
                'currency' => $currency,
                'status' => 'pending',
                'provider_status' => 'pending',
                'payer_message' => $data['payer_message'] ?? 'Odyssey X Vino payment',
                'meta' => [
                    'mock' => $this->gateway->isMock(),
                    'operator' => $operator,
                    'requested_at' => now()->toIso8601String(),
                ],
            ]);

            try {
                $result = $this->gateway->requestMobileMoneyCollection(
                    reference: $reference,
                    phone: $phone,
                    operator: $operator,
                    amount: $amount,
                    currency: $currency,
                );
            } catch (RuntimeException $e) {
                $payment->forceFill([
                    'status' => 'failed',
                    'provider_status' => 'failed',
                    'failed_at' => now(),
                    'meta' => array_merge($payment->meta ?? [], [
                        'error' => $e->getMessage(),
                    ]),
                ])->save();

                throw ValidationException::withMessages([
                    'payment' => [$e->getMessage()],
                ]);
            }

            $payment->forceFill([
                'external_id' => data_get($result, 'raw.id'),
                'status' => $result['status'] ?? 'pending',
                'provider_status' => $result['provider_status'] ?? 'pending',
                'meta' => array_merge($payment->meta ?? [], [
                    'request' => $result['raw'] ?? [],
                ]),
            ])->save();

            return $payment->fresh(['order', 'experienceBooking']);
        });
    }

    public function refreshStatus(Payment $payment): Payment
    {
        if ($payment->status !== 'pending') {
            return $payment;
        }

        $result = $this->gateway->getCollectionStatus($payment->transaction_reference);

        return $this->applyStatusResult($payment, $result);
    }

    public function resolveMock(Payment $payment, string $result): Payment
    {
        if (! $this->gateway->isMock() || ! $this->gateway instanceof MockLencoCollectionGateway) {
            throw ValidationException::withMessages([
                'payment' => ['Mock resolution is only available when LENCO_MOCK_MODE=true.'],
            ]);
        }

        if ($payment->status !== 'pending') {
            throw ValidationException::withMessages([
                'payment' => ['Only pending payments can be mock-resolved.'],
            ]);
        }

        $resolved = $this->gateway->resolve($payment->transaction_reference, $result);

        return $this->applyStatusResult($payment, $resolved);
    }

  public function handleWebhook(array $payload): ?Payment
    {
        $event = (string) ($payload['event'] ?? '');
        $data = $payload['data'] ?? [];
        $reference = $data['reference'] ?? null;

        if (! $reference || ! in_array($event, ['collection.successful', 'collection.failed'], true)) {
            return null;
        }

        $payment = Payment::query()->where('transaction_reference', $reference)->first();

        if (! $payment) {
            return null;
        }

        $provider = (string) ($data['status'] ?? ($event === 'collection.successful' ? 'successful' : 'failed'));

        return $this->applyStatusResult($payment, [
            'status' => $event === 'collection.successful' || $provider === 'successful' ? 'successful' : 'failed',
            'provider_status' => $provider,
            'raw' => $payload,
        ]);
    }

    /**
     * @param  array{status:string,provider_status:?string,raw?:array<string,mixed>}  $result
     */
    private function applyStatusResult(Payment $payment, array $result): Payment
    {
        $status = $result['status'] ?? 'pending';

        $payment->forceFill([
            'status' => $status,
            'provider_status' => $result['provider_status'] ?? $payment->provider_status,
            'paid_at' => $status === 'successful' ? ($payment->paid_at ?? now()) : $payment->paid_at,
            'failed_at' => $status === 'failed' ? ($payment->failed_at ?? now()) : null,
            'meta' => array_merge($payment->meta ?? [], [
                'last_status_check' => now()->toIso8601String(),
                'provider_payload' => $result['raw'] ?? [],
            ]),
        ])->save();

        if ($payment->order_id && $status === 'successful') {
            DB::transaction(function () use ($payment) {
                $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->first();
                if (! $order) {
                    return;
                }
                $this->inventory->commit($order);
                $order->forceFill([
                    'payment_status' => 'paid',
                    'order_status' => $order->order_status === 'pending' ? 'confirmed' : $order->order_status,
                ])->save();
            });
        }

        if ($payment->order_id && $status === 'failed') {
            DB::transaction(function () use ($payment) {
                $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->first();
                if (! $order) {
                    return;
                }
                $this->inventory->release($order);
                $order->forceFill(['payment_status' => 'failed'])->save();
            });
        }

        if ($payment->experience_booking_id && $status === 'successful') {
            $booking = ExperienceBooking::query()->find($payment->experience_booking_id);
            $nextStatus = $booking?->assignment_status === 'awaiting_assignment' ? 'awaiting_chef' : 'confirmed';

            ExperienceBooking::query()->whereKey($payment->experience_booking_id)->update([
                'payment_status' => 'paid',
                'status' => $nextStatus,
            ]);
        }

        if ($payment->experience_booking_id && $status === 'failed') {
            ExperienceBooking::query()->whereKey($payment->experience_booking_id)->update([
                'payment_status' => 'failed',
            ]);
        }

        return $payment->fresh(['order', 'experienceBooking']);
    }

    private function reusablePendingPayment(
        ?int $orderId = null,
        ?int $experienceBookingId = null,
        ?string $amount = null,
        ?string $method = null,
    ): ?Payment {
        $query = Payment::query()
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subMinutes(45))
            ->latest('id');

        if ($orderId) {
            $query->where('order_id', $orderId);
        }

        if ($experienceBookingId) {
            $query->where('experience_booking_id', $experienceBookingId);
        }

        $pending = $query->first();

        if (! $pending) {
            return null;
        }

        if ($amount !== null && abs((float) $pending->amount - (float) $amount) > 0.01) {
            return null;
        }

        if ($method !== null && $pending->payment_method !== $method) {
            return null;
        }

        return $pending;
    }

    private function operatorForMethod(string $method): string
    {
        return match ($method) {
            'airtel_money' => 'airtel',
            default => 'mtn',
        };
    }

    private function phoneForLenco(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '260') && strlen($digits) >= 12) {
            return '0'.substr($digits, 3);
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return $digits;
        }

        if (strlen($digits) === 9) {
            return '0'.$digits;
        }

        throw ValidationException::withMessages([
            'phone' => ['Enter a valid Zambian mobile money number (e.g. 0971234567).'],
        ]);
    }
}