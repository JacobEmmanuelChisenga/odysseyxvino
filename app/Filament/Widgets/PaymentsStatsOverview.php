<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use App\Support\AdminAccess;
use App\Support\Currency;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PaymentsStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '10s';

    protected ?string $heading = 'Payments overview';

    protected ?string $description = 'MoMo and card collections.';

    public static function canView(): bool
    {
        return AdminAccess::can('sales.payments');
    }

    protected function getStats(): array
    {
        $successfulToday = Payment::query()
            ->where('status', 'successful')
            ->whereDate('paid_at', today())
            ->count();
        $revenueToday = (float) Payment::query()
            ->where('status', 'successful')
            ->whereDate('paid_at', today())
            ->sum('amount');
        $pending = Payment::query()->where('status', 'pending')->count();
        $failed = Payment::query()
            ->where('status', 'failed')
            ->whereDate('created_at', '>=', now()->subDays(7))
            ->count();

        return [
            Stat::make('Collected today', Currency::format($revenueToday))
                ->description("{$successfulToday} successful")
                ->descriptionIcon(Heroicon::OutlinedBanknotes, IconPosition::Before)
                ->color('success')
                ->url(PaymentResource::getUrl('index')),
            Stat::make('Pending', (string) $pending)
                ->description('Awaiting confirmation')
                ->descriptionIcon(Heroicon::OutlinedClock, IconPosition::Before)
                ->color($pending > 0 ? 'warning' : 'success')
                ->url(PaymentResource::getUrl('index')),
            Stat::make('Failed (7 days)', (string) $failed)
                ->description('Needs follow-up')
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle, IconPosition::Before)
                ->color($failed > 0 ? 'danger' : 'success')
                ->url(PaymentResource::getUrl('index')),
        ];
    }
}
