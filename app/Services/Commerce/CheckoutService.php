<?php

namespace App\Services\Commerce;

use App\Models\Address;
use App\Models\Delivery;
use App\Models\DeliveryTimeSlot;
use App\Models\Order;
use App\Models\User;
use App\Models\WineVariant;
use App\Notifications\OrderPlacedNotification;
use App\Services\Location\LocationService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly CartService $carts,
        private readonly PromotionService $promotions,
        private readonly LocationService $locations,
    ) {}

    public function checkout(User $user, array $data): Order
    {
        $idempotencyKey = isset($data['idempotency_key']) ? trim((string) $data['idempotency_key']) : null;
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existing = $this->findOrderByIdempotencyKey($user, $idempotencyKey);
            if ($existing) {
                return $existing;
            }
        }

        return Cache::lock("checkout:user:{$user->id}", 25)->block(15, function () use ($user, $data, $idempotencyKey) {
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $existing = $this->findOrderByIdempotencyKey($user, $idempotencyKey);
                if ($existing) {
                    return $existing;
                }
            }

            return DB::transaction(function () use ($user, $data, $idempotencyKey) {
            $cart = $this->carts->getCart($user);

            if ($cart->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => ['Your cart is empty.'],
                ]);
            }

            foreach ($cart->items as $item) {
                $variant = $item->wineVariant;
                if (! $variant || ! $variant->status || ! $variant->wine?->status) {
                    throw ValidationException::withMessages([
                        'cart' => ['One or more items are no longer available.'],
                    ]);
                }
                if ($item->quantity > (int) $variant->stock_quantity) {
                    throw ValidationException::withMessages([
                        'cart' => ["Insufficient stock for {$variant->label}."],
                    ]);
                }
            }

            $address = Address::query()
                ->where('user_id', $user->id)
                ->whereKey($data['address_id'])
                ->firstOrFail();

            $location = $this->locations->resolveCheckoutLocation($address);
            $zoneId = $location['delivery_zone_id'];
            $deliveryFee = $location['delivery_fee'];
            $timeSlot = $this->resolveDeliveryTimeSlot($data['delivery_time_slot_id'] ?? null);
            $deliveryDate = $data['delivery_date'] ?? null;

            $promotion = $this->promotions->resolveActive($data['promotion_id'] ?? null);
            $discount = $this->promotions->calculateDiscount($promotion, $cart->items);

            $subtotal = round($cart->items->sum(fn ($item) => (float) $item->price * (int) $item->quantity), 2);
            $taxable = max($subtotal - $discount, 0);
            $vatRate = (float) config('wine.checkout.vat_rate', 0);
            $vatAmount = round($taxable * $vatRate, 2);
            $total = round($taxable + $vatAmount + $deliveryFee, 2);
            $formattedAddress = $location['delivery_address'];

            $order = Order::query()->create([
                'user_id' => $user->id,
                'order_number' => $this->generateOrderNumber(),
                'idempotency_key' => $idempotencyKey ?: null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'delivery_fee' => $deliveryFee,
                'vat_amount' => $vatAmount,
                'total_amount' => $total,
                'payment_status' => 'pending',
                'order_status' => 'pending',
                'address_id' => $address->id,
                'delivery_zone_id' => $zoneId,
                'delivery_date' => $deliveryDate,
                'delivery_time_slot_id' => $timeSlot->id,
                'delivery_address' => $formattedAddress,
                'delivery_latitude' => $location['delivery_latitude'],
                'delivery_longitude' => $location['delivery_longitude'],
                'delivery_zone_name' => $location['delivery_zone_name'],
                'delivery_area' => $location['delivery_area'],
                'delivery_notes' => $data['delivery_notes'] ?? null,
            ]);

            foreach ($cart->items as $item) {
                $lineSubtotal = round((float) $item->price * (int) $item->quantity, 2);

                $order->items()->create([
                    'wine_variant_id' => $item->wine_variant_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->price,
                    'subtotal' => $lineSubtotal,
                ]);

                $updated = WineVariant::query()
                    ->whereKey($item->wine_variant_id)
                    ->where('stock_quantity', '>=', $item->quantity)
                    ->decrement('stock_quantity', $item->quantity);

                if ($updated === 0) {
                    throw ValidationException::withMessages([
                        'cart' => ["Insufficient stock for {$variant->label}."],
                    ]);
                }
            }

            Delivery::query()->create([
                'order_id' => $order->id,
                'status' => 'pending',
                'delivery_date' => $deliveryDate,
                'delivery_time_slot_id' => $timeSlot->id,
                'delivery_address' => $formattedAddress,
                'delivery_notes' => $data['delivery_notes'] ?? null,
            ]);

            $cart->items()->delete();
            $cart->update(['status' => 'converted']);

            $order = $order->fresh([
                'items.wineVariant.wine',
                'payments',
                'deliveries',
                'deliveryZone',
                'deliveryTimeSlot',
                'address',
            ]);

            $user->notify(new OrderPlacedNotification($order));

            return $order;
            });
        });
    }

    private function findOrderByIdempotencyKey(User $user, string $key): ?Order
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->where('idempotency_key', $key)
            ->with([
                'items.wineVariant.wine',
                'payments',
                'deliveries',
                'deliveryZone',
                'deliveryTimeSlot',
                'address',
            ])
            ->first();
    }

    private function resolveDeliveryTimeSlot(?int $slotId): DeliveryTimeSlot
    {
        if ($slotId) {
            $slot = DeliveryTimeSlot::query()
                ->whereKey($slotId)
                ->where('status', true)
                ->first();

            if (! $slot) {
                throw ValidationException::withMessages([
                    'delivery_time_slot_id' => ['Delivery time slot is invalid or inactive.'],
                ]);
            }

            return $slot;
        }

        $slot = DeliveryTimeSlot::query()->where('status', true)->orderBy('sort_order')->first();
        if ($slot) {
            return $slot;
        }

        throw ValidationException::withMessages([
            'delivery_time_slot_id' => ['No delivery time slots are configured.'],
        ]);
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'WD-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
