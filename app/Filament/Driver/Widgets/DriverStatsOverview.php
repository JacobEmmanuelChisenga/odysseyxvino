<?php

namespace App\Filament\Driver\Widgets;

use App\Filament\Driver\Pages\ActiveDeliveries;
use App\Filament\Driver\Pages\CompletedDeliveries;
use App\Filament\Driver\Pages\TodayDeliveries;
use App\Filament\Driver\Support\DriverWork;
use App\Support\AdminAccess;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DriverStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '10s';

    protected ?string $heading = 'My shift';

    public static function canView(): bool
    {
        return AdminAccess::isDriver();
    }

    protected function getStats(): array
    {
        $today = DriverWork::today()->whereIn('status', DriverWork::activeStatuses())->count();
        $active = DriverWork::active()->count();
        $doneToday = DriverWork::query()
            ->where('status', 'delivered')
            ->whereDate('delivered_at', today())
            ->count();

        return [
            Stat::make("Today's jobs", (string) $today)
                ->description('Still to finish')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays, IconPosition::Before)
                ->color('primary')
                ->url(TodayDeliveries::getUrl()),
            Stat::make('Active', (string) $active)
                ->description('Assigned to you now')
                ->descriptionIcon(Heroicon::OutlinedTruck, IconPosition::Before)
                ->color($active > 0 ? 'warning' : 'success')
                ->url(ActiveDeliveries::getUrl()),
            Stat::make('Delivered today', (string) $doneToday)
                ->description('Completed this shift')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle, IconPosition::Before)
                ->color('success')
                ->url(CompletedDeliveries::getUrl()),
        ];
    }
}
