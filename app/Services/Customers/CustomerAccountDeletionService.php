<?php

namespace App\Services\Customers;

use App\Models\Address;
use App\Models\Cart;
use App\Models\DevicePushToken;
use App\Models\ExperienceBooking;
use App\Models\Order;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\Auth\PinService;
use App\Services\Commerce\CartService;
use App\Services\Commerce\OrderCancellationService;
use App\Services\Experiences\ExperienceBookingCancellationService;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerAccountDeletionService
{
    private const BLOCKING_ORDER_STATUSES = ['processing', 'packed', 'dispatched', 'delivered'];

    private const BLOCKING_BOOKING_STATUSES = ['preparing', 'on_the_way', 'arrived', 'in_progress'];

    public function __construct(
        private readonly PinService $pins,
        private readonly CartService $carts,
        private readonly OrderCancellationService $orderCancellations,
        private readonly ExperienceBookingCancellationService $bookingCancellations,
    ) {}

    public function deleteByCustomer(User $user, string $pin): void
    {
        if ($user->user_type !== 'customer') {
            throw ValidationException::withMessages([
                'account' => ['Only customer accounts can be deleted from the app.'],
            ]);
        }

        if ($user->deleted_at !== null) {
            throw ValidationException::withMessages([
                'account' => ['This account has already been deleted.'],
            ]);
        }

        $this->pins->attemptOrFail($user, $pin);

        DB::transaction(function () use ($user) {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $this->resolveOpenCommerce($locked);
            $this->assertNoBlockingFulfilment($locked);

            try {
                if ($locked->customerProfile) {
                    $this->carts->clear($locked);
                }
            } catch (\Throwable) {
                // empty cart is optional
            }

            DevicePushToken::query()->where('user_id', $locked->id)->delete();
            Address::query()->where('user_id', $locked->id)->delete();
            Wishlist::query()->where('user_id', $locked->id)->each(function (Wishlist $wishlist) {
                $wishlist->items()->delete();
                $wishlist->delete();
            });
            Cart::query()->where('user_id', $locked->id)->delete();

            $locked->tokens()->delete();

            $phonePlaceholder = 'deleted-'.$locked->id.'-'.Str::lower(Str::random(10));

            $profile = $locked->customerProfile;
            if ($profile) {
                $profile->forceFill([
                    'date_of_birth' => null,
                    'chat_nickname' => 'deleted_'.$locked->id.'_'.Str::lower(Str::random(6)),
                    'marketing_consent' => false,
                ])->save();
            }

            $locked->forceFill([
                'name' => 'Deleted account',
                'email' => null,
                'phone' => $phonePlaceholder,
                'pin' => null,
                'failed_pin_attempts' => 0,
                'pin_locked_until' => null,
                'status' => false,
                'deleted_at' => now(),
            ])->save();

            Audit::log(
                'customer.account_deleted',
                $locked,
                'Customer account deleted via mobile app',
                null,
                ['user_id' => $locked->id],
            );
        });
    }

    private function resolveOpenCommerce(User $user): void
    {
        $orders = Order::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();

        foreach ($orders as $order) {
            if ($this->orderCancellations->customerMayCancel($order)) {
                $this->orderCancellations->cancelByCustomer($user, $order);
            }
        }

        $bookings = ExperienceBooking::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();

        foreach ($bookings as $booking) {
            if ($this->bookingCancellations->customerMayCancel($booking)) {
                $this->bookingCancellations->cancelByCustomer($user, $booking);
            }
        }
    }

    private function assertNoBlockingFulfilment(User $user): void
    {
        $blockingOrder = Order::query()
            ->where('user_id', $user->id)
            ->whereIn('order_status', self::BLOCKING_ORDER_STATUSES)
            ->where('payment_status', 'paid')
            ->exists();

        if ($blockingOrder) {
            throw ValidationException::withMessages([
                'account' => ['You have a wine order that is already being fulfilled. Wait until delivery completes or contact support.'],
            ]);
        }

        $assignedDelivery = Order::query()
            ->where('user_id', $user->id)
            ->whereHas('deliveries', function ($query) {
                $query->whereIn('status', ['assigned', 'picked_up', 'in_transit', 'out_for_delivery']);
            })
            ->exists();

        if ($assignedDelivery) {
            throw ValidationException::withMessages([
                'account' => ['A delivery is in progress. You cannot delete your account until it is delivered or cancelled.'],
            ]);
        }

        $blockingBooking = ExperienceBooking::query()
            ->where('user_id', $user->id)
            ->whereIn('status', self::BLOCKING_BOOKING_STATUSES)
            ->exists();

        if ($blockingBooking) {
            throw ValidationException::withMessages([
                'account' => ['You have an experience that is underway. Finish or contact support before deleting your account.'],
            ]);
        }
    }
}