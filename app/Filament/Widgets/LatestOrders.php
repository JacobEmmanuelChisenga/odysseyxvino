<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\AdminAccess;
use App\Support\FilamentPanelResources;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class LatestOrders extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.latest-orders';

    protected int|string|array $columnSpan = [
        'md' => 2,
        'xl' => 2,
    ];

    public static function canView(): bool
    {
        return AdminAccess::can('sales.orders');
    }

    public function getHeading(): string
    {
        return 'Latest orders';
    }

    /**
     * @return Collection<int, Order>
     */
    public function getOrders(): Collection
    {
        return Order::query()
            ->with(['user', 'payments', 'items.wineVariant.wine'])
            ->latest('id')
            ->limit(6)
            ->get();
    }

    public function ordersIndexUrl(): ?string
    {
        return FilamentPanelResources::urlIfRegistered(OrderResource::class, 'index');
    }

    public function orderUrl(Order $order): ?string
    {
        return FilamentPanelResources::urlIfRegistered(OrderResource::class, 'view', ['record' => $order]);
    }

    public function itemsSummary(Order $order): string
    {
        if ($order->items->isEmpty()) {
            return 'No line items';
        }

        return $order->items
            ->map(function ($item): string {
                $name = $item->wineVariant?->wine?->name ?? 'Wine item';

                return "{$name} ×{$item->quantity}";
            })
            ->join(' · ');
    }

    public function latestPaymentMethod(Order $order): ?string
    {
        $payment = $order->payments->sortByDesc('id')->first();

        if (! $payment?->payment_method) {
            return null;
        }

        return match ($payment->payment_method) {
            'mtn_momo' => 'MTN MoMo',
            'airtel_money' => 'Airtel Money',
            default => ucfirst(str_replace('_', ' ', $payment->payment_method)),
        };
    }

    public function formatOrderStatus(string $status): string
    {
        return match ($status) {
            'dispatched' => 'Out for delivery',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public function orderStatusClass(string $status): string
    {
        return match ($status) {
            'delivered' => 'is-success',
            'dispatched', 'packed', 'processing', 'confirmed' => 'is-info',
            'cancelled' => 'is-danger',
            default => 'is-muted',
        };
    }

    public function paymentStatusClass(string $status): string
    {
        return match ($status) {
            'paid' => 'is-success',
            'pending' => 'is-warning',
            'failed' => 'is-danger',
            'refunded' => 'is-muted',
            default => 'is-muted',
        };
    }
}
