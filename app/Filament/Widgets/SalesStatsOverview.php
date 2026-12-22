<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\Payment;
use App\Support\AdminAccess;
use App\Support\Currency;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    public static function canView(): bool
    {
        return AdminAccess::can(['sales.orders', 'sales.payments']);
    }

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '10s';

    protected ?string $heading = 'Sales overview';

    protected ?string $description = 'Orders and MoMo collections at a glance.';

    protected function getStats(): array
    {
        $ordersToday = Order::query()->whereDate('created_at', today())->count();
        $openOrders = Order::query()
            ->whereIn('order_status', ['pending', 'confirmed', 'processing', 'packed', 'dispatched'])
            ->count();
        $paidOrders = Order::query()->where('payment_status', 'paid')->count();
        $revenue = (float) Order::query()
            ->where('payment_status', 'paid')
            ->sum('total_amount');
        $pendingPayments = Payment::query()->where('status', 'pending')->count();
        $successfulMomo = Payment::query()
            ->where('payment_method', 'mtn_momo')
            ->where('status', 'successful')
            ->count();

        return [
            Stat::make('Orders today', (string) $ordersToday)
                ->description("{$openOrders} open fulfilment")
                ->descriptionIcon(Heroicon::OutlinedShoppingBag, IconPosition::Before)
                ->color('primary')
                ->url(OrderResource::getUrl('index')),
            Stat::make('Paid revenue', Currency::format($revenue))
                ->description("{$paidOrders} paid orders")
                ->descriptionIcon(Heroicon::OutlinedBanknotes, IconPosition::Before)
                ->color('success'),
            Stat::make('MoMo collections', (string) $successfulMomo)
                ->description("{$pendingPayments} pending payments")
                ->descriptionIcon(Heroicon::OutlinedDevicePhoneMobile, IconPosition::Before)
                ->color($pendingPayments > 0 ? 'warning' : 'success'),
        ];
    }
}
